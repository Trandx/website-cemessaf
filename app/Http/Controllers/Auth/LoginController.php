<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Connexion au back-office.
 * - limitation des tentatives par couple e-mail + IP (config security.login_attempts) ;
 * - message d'erreur identique quel que soit le motif (pas d'énumération de comptes) ;
 * - régénération de session ; étape TOTP si la double authentification est active.
 */
class LoginController extends Controller
{
    /** Empreinte factice : le temps de réponse est le même que le compte existe ou non. */
    private const DUMMY_HASH = '$2y$12$ks471bQAEYp7Yq7br5wJiekZgEoagImGMDmPeCxNm7rXx1Py2LpZC';

    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ], [], ['email' => 'adresse électronique', 'password' => 'mot de passe']);

        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();
        $max = config('security.login_attempts', 5);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $audit->security('login.locked', 'Connexion bloquée après trop de tentatives', ['email' => $credentials['email']]);
            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives de connexion. Réessayez dans '.RateLimiter::availableIn($key).' secondes.',
            ]);
        }

        $user = User::query()->where('email', $credentials['email'])->first();
        // Vérification à temps constant, même si le compte n'existe pas.
        $valid = Hash::check($credentials['password'], $user?->password ?? self::DUMMY_HASH);

        if (! $user || ! $valid || ! $user->is_active) {
            RateLimiter::hit($key, 60);
            $audit->security('login.failed', 'Échec de connexion', ['email' => $credentials['email']]);
            throw ValidationException::withMessages(['email' => 'Ces identifiants ne correspondent à aucun compte actif.']);
        }

        RateLimiter::clear($key);

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put('login.2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => time()]);

            return redirect()->route('admin.two-factor');
        }

        return self::completeLogin($request, $user, $request->boolean('remember'));
    }

    public static function completeLogin(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        app(AuditLogger::class)->log('auth.login', 'Connexion au back-office', $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        app(AuditLogger::class)->log('auth.logout', 'Déconnexion', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Vous êtes déconnecté.');
    }
}
