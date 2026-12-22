<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Réinitialisation sécurisée du mot de passe : jeton à usage unique, durée
 * limitée (config/auth.php), réponse identique que le compte existe ou non,
 * fermeture de toutes les sessions après changement.
 */
class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function email(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:190']], [], ['email' => 'adresse électronique']);
        $status = Password::sendResetLink(['email' => $request->input('email'), 'is_active' => true]);
        $audit->security('password_reset.requested', 'Demande de réinitialisation de mot de passe', ['email' => $request->input('email'), 'status' => $status]);

        return back()->with('success', 'Si un compte actif correspond à cette adresse, un lien de réinitialisation vient d’être envoyé.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('admin.auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ], [], ['email' => 'adresse électronique', 'password' => 'mot de passe']);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            $audit->security('password_reset.failed', 'Échec de réinitialisation (jeton invalide ou expiré)', ['email' => $request->input('email')]);

            return back()->withInput($request->only('email'))->withErrors(['email' => 'Ce lien de réinitialisation est invalide ou a expiré. Faites une nouvelle demande.']);
        }
        $audit->log('auth.password_reset', 'Réinitialisation du mot de passe', User::query()->where('email', $request->input('email'))->first());

        return redirect()->route('admin.login')->with('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
    }
}
