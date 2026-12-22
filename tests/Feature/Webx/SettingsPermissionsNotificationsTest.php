<?php

namespace Tests\Feature\Webx;

use App\Enums\Role;
use App\Models\ContactProfile;
use App\Models\SocialIntegration;
use App\Notifications\IntegrationAlert;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesContactProfiles;
use Tests\Concerns\CreatesIntegrations;
use Tests\TestCase;

/** WX-16 à WX-18 : paramètres en sections, permissions, notifications, contacts dynamiques. */
class SettingsPermissionsNotificationsTest extends TestCase
{
    use CreatesContactProfiles, CreatesIntegrations, RefreshDatabase;

    public function test_settings_hub_has_site_and_cms_spaces_and_locks_unauthorized_ones(): void
    {
        $html = $this->actingAs($this->user(Role::SuperAdmin))->get(route('admin.settings.hub', ['espace' => 'site']))->assertOk()->getContent();
        $this->assertSame(10, substr_count($html, 'class="card card-body flex flex-col gap-1.5'));
        foreach (['Général', 'Apparence', 'Identité visuelle', 'SEO', 'Navigation', 'Médias', 'Intégrations', 'Sécurité'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $html = $this->actingAs($this->user(Role::SuperAdmin))->get(route('admin.settings.hub', ['espace' => 'cms']))->assertOk()->getContent();
        $this->assertSame(8, substr_count($html, 'class="card card-body flex flex-col gap-1.5'));
        foreach (['Utilisateurs et rôles', 'Stockage', 'Médiathèque', 'Notifications', 'Système', 'Extensions et intégrations'] as $label) {
            $this->assertStringContainsString($label, $html);
        }

        $this->actingAs($this->user(Role::Editor))->get(route('admin.settings.hub'))->assertOk()->assertSee('Accès réservé');
    }

    public function test_only_super_admin_edits_the_permission_matrix_and_changes_apply_immediately(): void
    {
        $this->actingAs($this->user(Role::Admin))->get(route('admin.permissions.edit'))->assertForbidden();

        $super = $this->user(Role::SuperAdmin);
        $matrix = config('permissions.defaults');
        $matrix['editor'] = array_values(array_diff($matrix['editor'], ['appointments.manage']));
        $this->actingAs($super)->put(route('admin.permissions.update'), ['matrix' => $matrix])->assertRedirect();

        $this->assertFalse(Permissions::roleHas(Role::Editor, 'appointments.manage'));
        $this->actingAs($this->user(Role::Editor))->get(route('admin.appointments.index'))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'permissions.updated']);

        $this->actingAs($super)->put(route('admin.permissions.update'), ['reset' => '1']);
        $this->assertTrue(Permissions::roleHas(Role::Editor, 'appointments.manage'));
    }

    public function test_unknown_permissions_are_ignored(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin))->put(route('admin.permissions.update'), ['matrix' => ['contributor' => ['content.create', 'everything.hack']]]);
        $this->assertFalse(Permissions::roleHas(Role::Contributor, 'everything.hack'));
        $this->assertTrue(Permissions::roleHas(Role::Contributor, 'content.create'));
    }

    public function test_notifications_are_listed_marked_read_and_never_redirect_off_site(): void
    {
        $admin = $this->user(Role::Admin);
        $integration = $this->integration('x', ['access_token' => 't']);
        $admin->notifyNow(new IntegrationAlert($integration, 'expiring'), ['database']);
        $notification = $admin->notifications()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('Notifications (1 non lue(s))', false);
        $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk()->assertSee($notification->data['title']);
        $this->actingAs($admin)->post(route('admin.notifications.read', $notification->id))->assertRedirect(route('admin.integrations.edit', $integration));
        $this->assertNotNull($notification->fresh()->read_at);

        $notification->forceFill(['data' => array_merge($notification->data, ['url' => 'https://evil.test/phish']), 'read_at' => null])->save();
        $response = $this->actingAs($admin)->from(route('admin.notifications.index'))->post(route('admin.notifications.read', $notification->id));
        $this->assertStringNotContainsString('evil.test', (string) $response->headers->get('Location'));

        // Les notifications d'un autre utilisateur sont inaccessibles.
        $this->actingAs($this->user(Role::Admin))->post(route('admin.notifications.read', $notification->id))->assertNotFound();
    }

    public function test_notification_settings_and_user_email_preference(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin)->put(route('admin.notification-settings.update'), ['notify_social_mail' => '0', 'notify_appointments_mail' => '1', 'notify_appointments_emails' => 'accueil@example.com; direction@example.com'])
            ->assertSessionHasNoErrors();
        $this->assertFalse(\App\Support\Notifier::mailEnabled('social'));
        $this->assertSame('accueil@example.com, direction@example.com', \App\Support\Settings::get('notify_appointments_emails'));

        $this->actingAs($admin)->put(route('admin.notification-settings.update'), ['notify_appointments_emails' => 'pas-une-adresse'])->assertSessionHasErrors('notify_appointments_emails');

        $this->actingAs($admin)->put(route('admin.profile.notifications'), ['notify_by_email' => '0']);
        $this->assertFalse($admin->fresh()->notify_by_email);
    }

    public function test_token_refresh_command_renews_or_alerts(): void
    {
        Notification::fake();
        Http::fake(['api.x.com/2/oauth2/token' => Http::response(['access_token' => 'new', 'refresh_token' => 'r2', 'expires_in' => 7200])]);
        $admin = $this->user(Role::Admin);
        $x = $this->integration('x', ['access_token' => 'old', 'refresh_token' => 'r1', 'client_id' => 'cid']);
        $x->forceFill(['token_expires_at' => now()->addHour()])->save();
        $fb = $this->integration('facebook', ['page_access_token' => 'tok']);
        $fb->forceFill(['token_expires_at' => now()->subHour(), 'status' => 'connected'])->save();

        $this->artisan('social:refresh-tokens')->assertSuccessful();

        $this->assertSame('new', $x->fresh()->credential('access_token'));
        $this->assertTrue($x->fresh()->token_expires_at->isAfter(now()->addHour()));
        $this->assertSame('expired', $fb->fresh()->status);
        Notification::assertSentTo($admin, IntegrationAlert::class);
    }

    public function test_contact_profiles_drive_the_floating_contact_button(): void
    {
        $profile = $this->contactProfile(['name' => 'Centre de Bafoussam'], whatsapp: false);
        $this->get('/')->assertOk()->assertSee('Centre de Bafoussam')->assertSee('tel:+237699000001', false)->assertDontSee('wa.me/237699000001', false);

        $admin = $this->user(Role::Admin);
        $channel = $profile->channels()->where('type', 'whatsapp')->first();
        $this->actingAs($admin)->put(route('admin.contacts.update', $profile), [
            'name' => 'Centre de Bafoussam', 'country_code' => '+237', 'phone' => '699 00 00 01', 'is_active' => '1', 'show_in_widget' => '1',
            'channels' => [
                ['id' => $profile->channels()->where('type', 'phone')->value('id'), 'type' => 'phone', 'is_active' => '1'],
                ['id' => $channel->id, 'type' => 'whatsapp', 'prefilled_message' => 'Bonjour', 'is_active' => '1'],
                ['type' => 'telegram', 'value' => 'cemessaf', 'is_active' => '1'],
            ],
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/')->assertSee('https://wa.me/237699000001?text=Bonjour', false)->assertSee('https://t.me/cemessaf', false);
    }

    public function test_contact_channel_urls_are_restricted_to_safe_schemes(): void
    {
        $this->actingAs($this->user(Role::Admin))->post(route('admin.contacts.store'), [
            'name' => 'Test', 'country_code' => '+237', 'channels' => [['type' => 'other', 'url' => 'javascript:alert(1)', 'is_active' => '1']],
        ])->assertSessionHasErrors('channels.0.url');
        $this->assertSame(0, ContactProfile::query()->count());
    }
}
