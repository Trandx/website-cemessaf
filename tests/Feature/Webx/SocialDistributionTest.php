<?php

namespace Tests\Feature\Webx;

use App\Enums\ContentStatus;
use App\Enums\Role;
use App\Jobs\PublishToSocialNetwork;
use App\Models\Post;
use App\Models\SocialPublication;
use App\Notifications\IntegrationAlert;
use App\Notifications\SocialPublicationFailed;
use App\Notifications\SocialPublicationSucceeded;
use App\Services\AuditLogger;
use App\Services\Social\SocialDistributor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\CreatesIntegrations;
use Tests\TestCase;

/** WX-06 à WX-09 : diffusion automatique, statuts par plateforme, relance, doublons. */
class SocialDistributionTest extends TestCase
{
    use CreatesIntegrations, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function eventPayload(array $extra = []): array
    {
        return array_merge([
            'type' => 'event', 'title' => 'Campagne de dépistage', 'excerpt' => 'Dépistage gratuit.', 'body' => 'Détails.',
            'event_starts_at' => now()->addWeek()->format('Y-m-d\TH:i'), 'event_location' => 'Douala',
            'status' => 'published', 'published_at' => '',
        ], $extra);
    }

    public function test_publishing_an_event_queues_one_job_per_selected_platform(): void
    {
        Queue::fake();
        $fb = $this->integration('facebook', ['page_access_token' => 'tok-fb-1234567890']);
        $tg = $this->integration('telegram', ['bot_token' => '123456789:AAHtestTokenValueForTelegramBot_xy']);
        $this->integration('x', ['access_token' => 'not-selected']);

        $this->actingAs($this->user(Role::Editor))
            ->post(route('admin.posts.store'), $this->eventPayload(['social' => [$fb->id, $tg->id], 'social_message' => [$fb->id => 'Texte Facebook']]))
            ->assertRedirect();

        $post = Post::query()->where('title', 'Campagne de dépistage')->firstOrFail();
        $this->assertSame(2, $post->socialPublications()->count());
        $this->assertSame('Texte Facebook', $post->socialPublications()->where('platform', 'facebook')->value('message'));
        Queue::assertPushed(PublishToSocialNetwork::class, 2);
        Queue::assertPushedOn('social', PublishToSocialNetwork::class);
    }

    public function test_a_scheduled_event_is_distributed_only_when_it_goes_online(): void
    {
        Queue::fake();
        $fb = $this->integration('facebook', ['page_access_token' => 'tok-fb-1234567890']);
        $this->actingAs($this->user(Role::Editor))
            ->post(route('admin.posts.store'), $this->eventPayload(['published_at' => now()->addDay()->format('Y-m-d\TH:i'), 'social' => [$fb->id]]));

        $post = Post::query()->firstOrFail();
        $this->assertSame(ContentStatus::Scheduled, $post->status);
        Queue::assertNothingPushed();
        $this->assertSame('pending', $post->socialPublications()->value('status'));

        $this->travel(2)->days();
        $this->artisan('content:publish-scheduled')->assertSuccessful();

        $this->assertTrue($post->fresh()->isPublished());
        Queue::assertPushed(PublishToSocialNetwork::class, 1);
    }

    public function test_dispatch_is_idempotent_and_never_duplicates_a_publication(): void
    {
        Queue::fake();
        $fb = $this->integration('facebook', ['page_access_token' => 'tok-fb-1234567890']);
        $post = Post::factory()->event()->create();
        $social = app(SocialDistributor::class);

        $social->schedule($post, [$fb->id]);
        $social->schedule($post, [$fb->id]);
        $this->assertSame(1, SocialPublication::query()->count());

        $this->assertSame(1, $social->dispatchPending($post));
        $this->assertSame(0, $social->dispatchPending($post));
        Queue::assertPushed(PublishToSocialNetwork::class, 1);
        $this->assertSame('social-publication-'.SocialPublication::query()->value('id'), (new PublishToSocialNetwork(SocialPublication::query()->value('id')))->uniqueId());
    }

    public function test_successful_job_marks_published_and_notifies(): void
    {
        Notification::fake();
        Http::fake(['graph.facebook.com/*' => Http::response(['id' => '123_456'])]);
        $admin = $this->user(Role::Admin);
        $publication = $this->pendingPublication();

        (new PublishToSocialNetwork($publication->id))->handle(app(AuditLogger::class));

        $publication->refresh();
        $this->assertSame('published', $publication->status);
        $this->assertSame('https://www.facebook.com/123_456', $publication->external_url);
        $this->assertSame(1, $publication->attempts);
        $this->assertSame('connected', $publication->integration->status);
        Notification::assertSentTo($admin, SocialPublicationSucceeded::class);

        // Une seconde exécution (doublon de file) ne republie pas.
        (new PublishToSocialNetwork($publication->id))->handle(app(AuditLogger::class));
        Http::assertSentCount(1);
    }

    public function test_a_publication_in_progress_is_never_sent_twice_but_a_stale_one_is_recovered(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['id' => '1_2'])]);
        $publication = $this->pendingPublication();
        $publication->update(['status' => 'processing', 'last_attempt_at' => now()]);

        (new PublishToSocialNetwork($publication->id))->handle(app(AuditLogger::class));
        Http::assertNothingSent();

        $publication->update(['last_attempt_at' => now()->subHour()]);
        (new PublishToSocialNetwork($publication->id))->handle(app(AuditLogger::class));
        $this->assertSame('published', $publication->fresh()->status);
    }

    public function test_one_platform_failing_does_not_affect_the_others(): void
    {
        Notification::fake();
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['code' => 100, 'message' => 'Invalid parameter']], 400),
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 3, 'chat' => ['username' => 'c']]]),
        ]);
        $post = Post::factory()->event()->create();
        $fb = $this->integration('facebook', ['page_access_token' => 'tok-fb-1234567890']);
        $tg = $this->integration('telegram', ['bot_token' => '123456789:AAHtestTokenValueForTelegramBot_xy']);
        app(SocialDistributor::class)->schedule($post, [$fb->id, $tg->id]);

        foreach (SocialPublication::query()->pluck('id') as $id) {
            (new PublishToSocialNetwork($id))->handle(app(AuditLogger::class));
        }

        $this->assertSame('failed', SocialPublication::query()->where('platform', 'facebook')->value('status'));
        $this->assertSame('published', SocialPublication::query()->where('platform', 'telegram')->value('status'));
        $this->assertStringContainsString('Invalid parameter', SocialPublication::query()->where('platform', 'facebook')->value('error'));
        $this->assertGreaterThan(0, SocialPublication::query()->where('platform', 'facebook')->first()->logs()->count());
    }

    public function test_expired_token_marks_integration_and_alerts_administrators(): void
    {
        Notification::fake();
        Http::fake(['*' => Http::response(['error' => ['code' => 190, 'message' => 'Session has expired']], 400)]);
        $admin = $this->user(Role::Admin);
        $publication = $this->pendingPublication();

        (new PublishToSocialNetwork($publication->id))->handle(app(AuditLogger::class));

        $this->assertSame('failed', $publication->fresh()->status);
        $this->assertSame('expired', $publication->integration->fresh()->status);
        Notification::assertSentTo($admin, IntegrationAlert::class);
        Notification::assertSentTo($admin, SocialPublicationFailed::class);
    }

    public function test_failed_publication_can_be_retried_manually_or_cancelled(): void
    {
        Queue::fake();
        $publication = $this->pendingPublication();
        $publication->update(['status' => 'failed', 'error' => 'Erreur', 'dispatched_at' => now()]);
        $editor = $this->user(Role::Editor);

        $this->actingAs($editor)->post(route('admin.social.retry', $publication))->assertRedirect();
        $this->assertSame('pending', $publication->fresh()->status);
        Queue::assertPushed(PublishToSocialNetwork::class, 1);

        $publication->update(['dispatched_at' => now()]);
        $this->actingAs($editor)->post(route('admin.social.cancel', $publication))->assertRedirect();
        $this->assertSame('cancelled', $publication->fresh()->status);

        $this->actingAs($editor)->get(route('admin.social.history'))->assertOk()->assertSee('Annulée');
    }

    public function test_contributor_cannot_trigger_distribution(): void
    {
        $publication = $this->pendingPublication();
        $publication->update(['status' => 'failed']);
        $this->actingAs($this->user(Role::Contributor))->post(route('admin.social.retry', $publication))->assertForbidden();
        $this->actingAs($this->user(Role::Contributor))->get(route('admin.social.history'))->assertForbidden();
    }

    public function test_assisted_share_platforms_wait_for_manual_confirmation(): void
    {
        $post = Post::factory()->event()->create();
        $tiktok = $this->integration('tiktok', [], ['account_id' => null]);
        app(SocialDistributor::class)->schedule($post, [$tiktok->id]);
        $publication = SocialPublication::query()->firstOrFail();

        (new PublishToSocialNetwork($publication->id))->handle(app(AuditLogger::class));
        $this->assertTrue($publication->fresh()->needsManualShare());

        $this->actingAs($this->user(Role::Editor))->post(route('admin.social.shared', $publication), ['external_url' => 'https://www.tiktok.com/@cemessaf/video/1'])->assertRedirect();
        $this->assertSame('published', $publication->fresh()->status);
    }

    public function test_social_preview_returns_adapted_text_with_length(): void
    {
        $post = Post::factory()->event()->create(['title' => 'Atelier santé']);
        $x = $this->integration('x', ['access_token' => 'tok']);

        $this->actingAs($this->user(Role::Editor))
            ->postJson(route('admin.social.preview', $post), ['integration' => $x->id, 'message' => 'Venez nombreux'])
            ->assertOk()->assertJsonPath('max', 280)->assertJson(fn ($json) => $json->where('text', fn ($t) => str_contains($t, 'Venez nombreux'))->etc());
    }

    private function pendingPublication(): SocialPublication
    {
        $post = Post::factory()->event()->create();
        $fb = $this->integration('facebook', ['page_access_token' => 'tok-fb-1234567890']);
        app(SocialDistributor::class)->schedule($post, [$fb->id]);

        return SocialPublication::query()->with('integration')->firstOrFail();
    }
}
