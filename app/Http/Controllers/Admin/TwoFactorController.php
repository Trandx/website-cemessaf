<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Activation, confirmation et désactivation de la double authentification (TOTP). */
class TwoFactorController extends Controller
{
    use HandlesContent;

    public function enable(Request $request, TwoFactorService $tfa): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']], [], ['current_password' => 'mot de passe actuel']);
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => $tfa->generateSecret(), 'two_factor_confirmed_at' => null])->save();

        return back()->with('info', 'Scannez le QR code avec votre application, puis saisissez le code affiché pour confirmer.');
    }

    public function confirm(Request $request, TwoFactorService $tfa): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']], [], ['code' => 'code']);
        $user = $request->user();
        if (! $user->two_factor_secret || ! $tfa->verify($user->two_factor_secret, $request->input('code'), 'u'.$user->id)) {
            return back()->withErrors(['code' => 'Code incorrect. Vérifiez l’heure de votre téléphone et réessayez.']);
        }
        $codes = $tfa->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes),
        ])->save();
        $this->audit('auth.2fa_enabled', 'Activation de la double authentification', $user);

        return back()->with('success', 'Double authentification activée.')->with('recovery_codes', $codes);
    }

    public function regenerate(Request $request, TwoFactorService $tfa): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']], [], ['current_password' => 'mot de passe actuel']);
        $codes = $tfa->generateRecoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes)])->save();
        $this->audit('auth.2fa_codes_regenerated', 'Régénération des codes de secours', $request->user());

        return back()->with('success', 'Nouveaux codes de secours générés.')->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']], [], ['current_password' => 'mot de passe actuel']);
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();
        $this->audit('auth.2fa_disabled', 'Désactivation de la double authentification', $user);

        return back()->with('success', 'Double authentification désactivée.');
    }
}
