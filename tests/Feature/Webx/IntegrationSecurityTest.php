<?php

namespace Tests\Feature\Webx;

use App\Enums\Role;
use App\Models\Post;
use App\Models\SocialIntegration;
use App\Models\SocialPublication;
use App\Services\Social\SocialDistributor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\CreatesIntegrations;
use Tests\TestCase;

/** WX-03 à WX-05 et sécurité : chiffrement, non-exposition, révocation, webhooks signés. */
class IntegrationSecurityTest extends TestCase
{
    use CreatesIntegrations, RefreshDatabase;

    private const SECRET = 'EAAsuperSecretPageToken0123456789XYZ';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    public function test_credentials_are_encrypted_at_rest(): void
    {
        $i = $this->integration('facebook', ['page_access_token' => self::SECRET, 'app_secret' => 'appsecret-value-123']);

        $raw = DB::table('social_integrations')->where('id', $i->id)->value('credentials');
        $this->assertStringNotContainsString(self::SECRET, $raw);
        $this->assertStringNotContainsString('appsecret-value-123', $raw);
        $this->assertSame(self::SECRET, $i->credential('page_access_token'));
    }

    public function test_credentials_are_never_serialized_or_rendered(): void
    {
        $i = $this->integration('facebook', ['page_access_token' => self::SECRET, 'app_secret' => 'appsecret-value-123']);
        $this->assertArrayNotHasKey('credentials', $i->toArray());
        $this->assertStringNotContainsString(self::SECRET, $i->toJson());

        $admin = $this->user(Role::Admin);
        foreach ([route('admin.integrations.index'), route('admin.integrations.edit', $i)] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertDontSee(self::SECRET)->assertDontSee('appsecret-value-123');
        }
        $this->actingAs($admin)->get(route('admin.integrations.edit', $i))->assertSee('Configuré');
    }

    public function test_blank_secret_keeps_the_stored_value_and_new_value_replaces_it(): void
    {
        $i = $this->integration('facebook', ['page_access_token' => self::SECRET]);
        $admin = $this->user(Role::Admin);

        $this->actingAs($admin)->put(route('admin.integrations.update', $i), [
            'platform' => 'facebook', 'name' => 'Page Douala', 'account_id' => '111', 'is_active' => '1', 'credentials' => ['page_access_token' => ''],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(self::SECRET, $i->fresh()->credential('page_access_token'));
        $this->assertSame('Page Douala', $i->fresh()->name);

        $this->actingAs($admin)->put(route('admin.integrations.update', $i), [
            'platform' => 'facebook', 'name' => 'Page Douala', 'account_id' => '111', 'credentials' => ['page_access_token' => 'EAAnewToken987654321'],
        ]);
        $this->assertSame('EAAnewToken987654321', $i->fresh()->credential('page_access_token'));
    }

    public function test_only_authorized_users_manage_integrations(): void
    {
        $i = $this->integration('facebook', ['page_access_token' => self::SECRET]);
        foreach ([Role::Editor, Role::Contributor] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('admin.integrations.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.integrations.edit', $i))->assertForbidden();
            $this->actingAs($user)->delete(route('admin.integrations.destroy', $i))->assertForbidden();
        }
        $this->assertDatabaseHas('social_integrations', ['id' => $i->id]);
    }

    public function test_creating_an_integration_validates_required_credentials(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->post(route('admin.integrations.store'), ['platform' => 'telegram', 'name' => 'Canal', 'account_id' => '@canal'])
            ->assertSessionHasErrors('credentials.bot_token');

        $this->actingAs($admin)->post(route('admin.integrations.store'), ['platform' => 'telegram', 'name' => 'Canal', 'account_id' => '@canal', 'credentials' => ['bot_token' => '123456789:AAHtestTokenValueForTelegramBot_xy']])
            ->assertRedirect();
        $this->assertSame(1, SocialIntegration::query()->count());
    }

    public function test_connection_test_updates_status_without_exposing_the_token(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 190, 'message' => 'Error validating access token: '.self::SECRET]], 400)]);
        $i = $this->integration('facebook', ['page_access_token' => self::SECRET]);

        $response = $this->actingAs($this->user(Role::Admin))->post(route('admin.integrations.test', $i));

        $response->assertRedirect();
        $this->assertSame('expired', $i->fresh()->status);
        $this->assertStringNotContainsString(self::SECRET, (string) $i->fresh()->last_error);
        $this->assertStringNotContainsString(self::SECRET, (string) session('error'));
    }

    public function test_deleting_an_integration_revokes_wipes_and_cancels_pending(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['success' => true])]);
        $i = $this->integration('facebook', ['page_access_token' => self::SECRET]);
        $post = Post::factory()->event()->draft()->create();
        app(SocialDistributor::class)->schedule($post, [$i->id]);

        $this->actingAs($this->user(Role::Admin))->delete(route('admin.integrations.destroy', $i))->assertRedirect(route('admin.integrations.index'));

        $this->assertDatabaseMissing('social_integrations', ['id' => $i->id]);
        $this->assertSame('cancelled', SocialPublication::query()->value('status'), 'historique conservé, diffusion annulée');
        Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_contains($r->url(), 'permissions'));
    }

    public function test_secrets_are_masked_in_application_logs(): void
    {
        $file = storage_path('logs/redaction-test.log');
        @unlink($file);
        config(['logging.channels.redaction' => ['driver' => 'single', 'path' => $file, 'tap' => [\App\Logging\RedactSecrets::class]]]);

        Log::channel('redaction')->error('Échec https://graph.facebook.com/v23.0/me?access_token='.self::SECRET, [
            'authorization' => 'Bearer abc.def.ghi', 'credentials' => ['bot_token' => 'x'], 'url' => 'https://api.telegram.org/bot123456789:AAHtestTokenValueForTelegramBot_xy/sendMessage',
        ]);

        $log = file_get_contents($file);
        @unlink($file);
        $this->assertStringNotContainsString(self::SECRET, $log);
        $this->assertStringNotContainsString('abc.def.ghi', $log);
        $this->assertStringNotContainsString('AAHtestTokenValueForTelegramBot_xy', $log);
        $this->assertStringContainsString('[masqué]', $log);
    }

    public function test_meta_webhook_verification_requires_the_configured_token(): void
    {
        $this->integration('whatsapp', ['access_token' => 'tok', 'verify_token' => 'verif-123']);

        $this->get('/webhooks/meta?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=42')->assertForbidden();
        $this->get('/webhooks/meta?hub.mode=subscribe&hub.verify_token=verif-123&hub.challenge=42')->assertOk()->assertSeeText('42');
    }

    public function test_meta_webhook_rejects_invalid_signatures_and_records_delivery_status(): void
    {
        $i = $this->integration('whatsapp', ['access_token' => 'tok', 'app_secret' => 'meta-app-secret']);
        $post = Post::factory()->event()->create();
        $publication = SocialPublication::query()->create(['post_id' => $post->id, 'social_integration_id' => $i->id, 'platform' => 'whatsapp', 'integration_name' => 'WA', 'status' => 'published', 'meta' => ['message_ids' => ['wamid.ABC']]]);
        $body = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.ABC', 'status' => 'delivered']]]]]]]]);

        $this->call('POST', '/webhooks/meta', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=forged'], $body)->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.webhook.invalid_signature']);

        $signature = 'sha256='.hash_hmac('sha256', $body, 'meta-app-secret');
        $this->call('POST', '/webhooks/meta', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature], $body)->assertOk();
        $this->assertSame(1, $publication->fresh()->meta['delivery']['delivered']);
    }

    public function test_telegram_webhook_requires_the_secret_header(): void
    {
        $i = $this->integration('telegram', ['bot_token' => '123456789:AAHtestTokenValueForTelegramBot_xy', 'webhook_secret' => 'tg-secret']);

        $this->postJson('/webhooks/telegram/'.$i->id, ['update_id' => 1])->assertForbidden();
        $this->postJson('/webhooks/telegram/'.$i->id, ['update_id' => 1], ['X-Telegram-Bot-Api-Secret-Token' => 'tg-secret'])->assertOk();
    }
}
