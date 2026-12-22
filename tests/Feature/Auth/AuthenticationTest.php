<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/connexion');
        $this->get('/admin/pages')->assertRedirect('/admin/connexion');
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = $this->user();
        $this->get('/admin/connexion')->assertOk()->assertSee('Se connecter');
        $this->post('/admin/connexion', ['email' => $user->email, 'password' => 'Secret#Password123'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'user_id' => $user->id]);

        $this->post('/admin/deconnexion')->assertRedirect('/admin/connexion');
        $this->assertGuest();
    }

    public function test_wrong_password_and_inactive_accounts_get_the_same_message(): void
    {
        $user = $this->user();
        $inactive = User::factory()->inactive()->create();

        $this->post('/admin/connexion', ['email' => $user->email, 'password' => 'mauvais'])->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent à aucun compte actif.']);
        $this->post('/admin/connexion', ['email' => $inactive->email, 'password' => 'Secret#Password123'])->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent à aucun compte actif.']);
        $this->post('/admin/connexion', ['email' => 'inconnu@example.com', 'password' => 'x'])->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent à aucun compte actif.']);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.login.failed']);
    }

    public function test_login_is_locked_after_too_many_attempts(): void
    {
        $user = $this->user();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/connexion', ['email' => $user->email, 'password' => 'mauvais']);
        }
        $this->post('/admin/connexion', ['email' => $user->email, 'password' => 'Secret#Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.login.locked']);
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/admin')->assertOk();
        $user->update(['is_active' => false]);
        $this->get('/admin')->assertRedirect('/admin/connexion');
        $this->assertGuest();
    }

    public function test_two_factor_challenge(): void
    {
        $tfa = app(TwoFactorService::class);
        $user = $this->user(Role::Admin);
        $secret = $tfa->generateSecret();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => [hash('sha256', 'abcde-fghij')]])->save();

        $this->post('/admin/connexion', ['email' => $user->email, 'password' => 'Secret#Password123'])->assertRedirect('/admin/deux-facteurs');
        $this->assertGuest();

        $this->post('/admin/deux-facteurs', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/admin/deux-facteurs', ['code' => $tfa->codeAt($secret, time())])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_code_works_only_once(): void
    {
        $user = $this->user(Role::Admin);
        $user->forceFill(['two_factor_secret' => app(TwoFactorService::class)->generateSecret(), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => [hash('sha256', 'abcde-fghij')]])->save();

        $this->post('/admin/connexion', ['email' => $user->email, 'password' => 'Secret#Password123']);
        $this->post('/admin/deux-facteurs', ['recovery_code' => 'abcde-fghij'])->assertRedirect('/admin');
        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_enabling_two_factor_from_profile(): void
    {
        $user = $this->user(Role::Admin);
        $this->actingAs($user)->post(route('admin.profile.two-factor.enable'), ['current_password' => 'Secret#Password123'])->assertRedirect();
        $secret = $user->fresh()->two_factor_secret;
        $this->assertNotNull($secret);
        $this->get(route('admin.profile.edit'))->assertSee('data-qr="otpauth://totp/', false);

        $this->post(route('admin.profile.two-factor.confirm'), ['code' => app(TwoFactorService::class)->codeAt($secret, time())])
            ->assertSessionHas('recovery_codes');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->post('/admin/mot-de-passe-oublie', ['email' => $user->email])->assertSessionHas('success');
        $this->post('/admin/mot-de-passe-oublie', ['email' => 'inconnu@example.com'])->assertSessionHas('success'); // pas d'énumération

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post('/admin/reinitialiser', ['token' => $token, 'email' => $user->email, 'password' => 'faible', 'password_confirmation' => 'faible'])->assertSessionHasErrors('password');
        $this->post('/admin/reinitialiser', ['token' => $token, 'email' => $user->email, 'password' => 'Nouveau#Pass2026', 'password_confirmation' => 'Nouveau#Pass2026'])->assertRedirect('/admin/connexion');
        $this->post('/admin/connexion', ['email' => $user->email, 'password' => 'Nouveau#Pass2026'])->assertRedirect('/admin');
    }

    public function test_passwords_are_hashed(): void
    {
        $user = $this->user();
        $this->assertNotSame('Secret#Password123', $user->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $user->getRawOriginal('password'));
    }
}
