<?php

namespace Tests\Feature\Webx;

use App\Models\Post;
use App\Services\MediaService;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\PublishException;
use App\Services\Social\Exceptions\TemporaryPublishException;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\TextFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesIntegrations;
use Tests\TestCase;

/**
 * Connecteurs réels testés contre des réponses simulées (Http::fake) :
 * format des requêtes envoyées aux API et interprétation des réponses.
 */
class SocialConnectorsTest extends TestCase
{
    use CreatesIntegrations, RefreshDatabase;

    private const TOKEN = 'EAAtestTokenValue1234567890abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('public');
    }

    private function event(bool $withImage = false): Post
    {
        $post = Post::factory()->event()->create(['title' => 'Journée de dépistage visuel', 'excerpt' => 'Dépistage gratuit des troubles de la vue.']);
        if ($withImage) {
            $post->update(['cover_path' => app(MediaService::class)->storeImage($this->jpeg(), 'posts')['path']]);
        }

        return $post->fresh();
    }

    public function test_facebook_publishes_text_and_link_on_the_page(): void
    {
        Http::fake(['graph.facebook.com/*/1234567890/feed' => Http::response(['id' => '1234567890_42'])]);
        $i = $this->integration('facebook', ['page_access_token' => self::TOKEN]);

        $result = $i->connector()->publish($i, SocialPayload::fromPost($this->event()));

        $this->assertSame('1234567890_42', $result->externalId);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/feed')
            && $r['access_token'] === self::TOKEN
            && str_contains($r['message'], 'Journée de dépistage visuel')
            && str_contains($r['link'], '/evenements/'));
    }

    public function test_facebook_uses_photo_endpoint_when_the_event_has_an_image(): void
    {
        Http::fake(['graph.facebook.com/*/photos' => Http::response(['id' => '9', 'post_id' => '1234567890_9'])]);
        $i = $this->integration('facebook', ['page_access_token' => self::TOKEN]);

        $i->connector()->publish($i, SocialPayload::fromPost($this->event(true)));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/photos') && str_ends_with($r['url'], '-social.jpg'));
    }

    public function test_instagram_creates_then_publishes_a_media_container(): void
    {
        Http::fake([
            'graph.facebook.com/*/1234567890/media' => Http::response(['id' => 'container-1']),
            'graph.facebook.com/*/1234567890/media_publish' => Http::response(['id' => 'media-1']),
            'graph.facebook.com/*/media-1*' => Http::response(['permalink' => 'https://www.instagram.com/p/abc/']),
        ]);
        $i = $this->integration('instagram', ['access_token' => self::TOKEN]);

        $result = $i->connector()->publish($i, SocialPayload::fromPost($this->event(true)));

        $this->assertSame('https://www.instagram.com/p/abc/', $result->externalUrl);
        Http::assertSent(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/media_publish') && $r['creation_id'] === 'container-1');
    }

    public function test_instagram_refuses_an_event_without_image(): void
    {
        $i = $this->integration('instagram', ['access_token' => self::TOKEN]);
        $this->expectException(PublishException::class);
        $i->connector()->publish($i, SocialPayload::fromPost($this->event()));
    }

    public function test_linkedin_posts_an_article_for_the_organization(): void
    {
        Http::fake(['api.linkedin.com/rest/posts' => Http::response('', 201, ['x-restli-id' => 'urn:li:share:77'])]);
        $i = $this->integration('linkedin', ['access_token' => 'li-token-abcdef']);

        $result = $i->connector()->publish($i, SocialPayload::fromPost($this->event()));

        $this->assertSame('urn:li:share:77', $result->externalId);
        Http::assertSent(fn (Request $r) => $r->hasHeader('LinkedIn-Version', config('social.linkedin.api_version'))
            && $r->hasHeader('Authorization', 'Bearer li-token-abcdef')
            && $r['author'] === 'urn:li:organization:1234567890'
            && isset($r['content']['article']['source']));
    }

    public function test_telegram_sends_a_message_to_the_channel(): void
    {
        Http::fake([
            'api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 15, 'chat' => ['username' => 'cemessaf']]]),
        ]);
        $i = $this->integration('telegram', ['bot_token' => '123456789:AAHtestTokenValueForTelegramBot_xy'], ['account_id' => '@cemessaf']);

        $result = $i->connector()->publish($i, SocialPayload::fromPost($this->event()));

        $this->assertSame('https://t.me/cemessaf/15', $result->externalUrl);
        Http::assertSent(fn (Request $r) => $r['chat_id'] === '@cemessaf' && $r['parse_mode'] === 'HTML');
    }

    public function test_x_respects_the_280_character_limit(): void
    {
        Http::fake(['api.x.com/2/tweets' => Http::response(['data' => ['id' => '1800']], 201)]);
        $i = $this->integration('x', ['access_token' => 'x-token-abcdef']);
        $post = $this->event();
        $post->update(['excerpt' => str_repeat('Information importante pour les patients. ', 11)]);

        $result = $i->connector()->publish($i, SocialPayload::fromPost($post->fresh()));

        $this->assertSame('https://x.com/i/web/status/1800', $result->externalUrl);
        Http::assertSent(function (Request $r) {
            $text = $r['text'];
            $length = mb_strlen(preg_replace('#https?://\S+#', str_repeat('x', 23), $text));

            return $length <= 280 && str_contains($text, '/evenements/');
        });
    }

    public function test_whatsapp_sends_approved_template_to_opted_in_recipients_only(): void
    {
        Http::fake(['graph.facebook.com/*/1234567890/messages' => Http::sequence()
            ->push(['messages' => [['id' => 'wamid.1']]])
            ->push(['messages' => [['id' => 'wamid.2']]])]);
        $i = $this->integration('whatsapp', ['access_token' => self::TOKEN], [], ['recipients' => "237670000001\n237670000002", 'template_name' => 'nouvel_evenement', 'template_language' => 'fr']);

        $result = $i->connector()->publish($i, SocialPayload::fromPost($this->event()));

        $this->assertSame(['wamid.1', 'wamid.2'], $result->meta['message_ids']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['type'] === 'template' && $r['template']['name'] === 'nouvel_evenement' && $r['to'] === '237670000001');
    }

    public function test_whatsapp_without_recipients_fails_with_a_clear_message(): void
    {
        $i = $this->integration('whatsapp', ['access_token' => self::TOKEN]);
        $this->expectExceptionMessage('Aucun destinataire abonné');
        $i->connector()->publish($i, SocialPayload::fromPost($this->event()));
    }

    public function test_whatsapp_assisted_share_link_contains_the_event_text(): void
    {
        $link = \App\Services\Social\Connectors\WhatsAppConnector::shareLink(SocialPayload::fromPost($this->event()));
        $this->assertStringStartsWith('https://wa.me/?text=', $link);
        $this->assertStringContainsString(rawurlencode('Journée de dépistage visuel'), $link);
    }

    public function test_youtube_uploads_the_event_video_with_a_resumable_session(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.fresh', 'expires_in' => 3600]),
            'www.googleapis.com/upload/youtube/v3/videos?upload_id=xyz' => Http::response(['id' => 'dQw4w9WgXcQ']),
            'www.googleapis.com/upload/youtube/v3/videos*' => Http::response('', 200, ['Location' => 'https://www.googleapis.com/upload/youtube/v3/videos?upload_id=xyz']),
        ]);
        $post = $this->event();
        Storage::disk('public')->put('media/videos/test.mp4', str_repeat("\0", 2048));
        $post->mediaItems()->create(['collection' => 'videos', 'kind' => 'video', 'path' => 'media/videos/test.mp4', 'mime_type' => 'video/mp4', 'size' => 2048]);
        $i = $this->integration('youtube', ['client_id' => 'cid', 'client_secret' => 'csecret', 'refresh_token' => '1//refresh']);

        $result = $i->connector()->publish($i, SocialPayload::fromPost($post->fresh()));

        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $result->externalUrl);
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->hasHeader('Authorization', 'Bearer ya29.fresh'));
    }

    public function test_youtube_requires_a_video(): void
    {
        $i = $this->integration('youtube', ['client_id' => 'cid', 'client_secret' => 'csecret', 'refresh_token' => '1//refresh']);
        $this->expectExceptionMessage('YouTube n’accepte que des vidéos');
        $i->connector()->publish($i, SocialPayload::fromPost($this->event()));
    }

    public function test_errors_are_classified_and_secrets_never_leak_in_messages(): void
    {
        $i = $this->integration('facebook', ['page_access_token' => self::TOKEN]);
        $payload = SocialPayload::fromPost($this->event());

        Http::fake(['*' => Http::sequence()
            ->push(['error' => ['code' => 190, 'message' => 'Invalid token '.self::TOKEN]], 400)
            ->push(['error' => ['code' => 4, 'message' => 'Application request limit reached']], 400)
            ->push(['error' => ['code' => 100, 'message' => 'Invalid parameter']], 400)]);
        try {
            $i->connector()->publish($i, $payload);
            $this->fail('Exception attendue');
        } catch (TokenExpiredException $e) {
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }

        try {
            $i->connector()->publish($i, $payload);
            $this->fail('Exception attendue');
        } catch (TemporaryPublishException $e) {
            $this->assertStringContainsString('temporaire', $e->getMessage());
        }

        $this->expectException(PublishException::class);
        $this->expectExceptionMessage('Refus de la plateforme');
        $i->connector()->publish($i, $payload);
    }

    public function test_connection_test_reports_account_name_without_publishing(): void
    {
        Http::fake(['api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'cemessaf_bot']]),
            'api.telegram.org/*/getChat*' => Http::response(['ok' => true, 'result' => ['title' => 'CEMESSAF Infos', 'username' => 'cemessaf']])]);
        $i = $this->integration('telegram', ['bot_token' => '123456789:AAHtestTokenValueForTelegramBot_xy'], ['account_id' => '@cemessaf']);

        $result = $i->connector()->test($i);

        $this->assertTrue($result->ok);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'send'));
    }

    public function test_text_is_adapted_per_platform(): void
    {
        $payload = SocialPayload::fromPost($this->event());
        $this->assertLessThanOrEqual(280, mb_strlen(app(\App\Services\Social\ConnectorRegistry::class)->for('x')->format($payload)) + 0);
        $this->assertStringContainsString('Journée de dépistage visuel', TextFormatter::fit($payload, 5000));
        $custom = SocialPayload::fromPost($this->event(), 'Texte personnalisé pour Facebook');
        $this->assertStringContainsString('Texte personnalisé pour Facebook', TextFormatter::fit($custom, 5000));
    }
}
