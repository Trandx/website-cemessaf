<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Seconde étape de connexion : code TOTP ou code de secours à usage unique. */
class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.two-factor');
    }

    public function store(Request $request, TwoFactorService $tfa, AuditLogger $audit): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Votre session de connexion a expiré. Recommencez.']);
        }
        $request->validate(['code' => ['nullable', 'string', 'max:20'], 'recovery_code' => ['nullable', 'string', 'max:20']]);

        $ok = false;
        if ($request->filled('code')) {
            $ok = $tfa->verify($user->two_factor_secret, $request->input('code'), 'u'.$user->id);
        } elseif ($request->filled('recovery_code')) {
            $hash = hash('sha256', trim(strtolower($request->input('recovery_code'))));
            $codes = $user->two_factor_recovery_codes ?? [];
            if (in_array($hash, $codes, true)) {
                $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff($codes, [$hash]))])->save();
                $audit->log('auth.2fa_recovery_used', 'Utilisation d’un code de secours', $user, [], $user->id);
                $ok = true;
            }
        }

        if (! $ok) {
            $audit->security('two_factor.failed', 'Code de double authentification invalide', ['user_id' => $user->id]);

            return back()->withErrors(['code' => 'Code invalide. Réessayez.']);
        }

        $remember = (bool) $request->session()->pull('login.2fa')['remember'];

        return LoginController::completeLogin($request, $user, $remember);
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('login.2fa');
        if (! $pending || time() - $pending['at'] > 300) {
            $request->session()->forget('login.2fa');

            return null;
        }

        return User::query()->where('is_active', true)->find($pending['id']);
    }
}
