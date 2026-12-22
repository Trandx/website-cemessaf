<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use HandlesContent;

    public function edit(Request $request, TwoFactorService $tfa): View
    {
        $user = $request->user();
        $pendingSecret = ! $user->hasTwoFactorEnabled() ? $user->two_factor_secret : null;

        return view('admin.profile.edit', [
            'user' => $user,
            'pendingSecret' => $pendingSecret,
            'otpauth' => $pendingSecret ? $tfa->otpauthUri($pendingSecret, $user->email) : null,
            'recoveryCodes' => session('recovery_codes'),
            'sessions' => DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->limit(5)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users')->ignore($user->id)],
        ], [], ['name' => 'nom', 'email' => 'adresse électronique']));
        $this->audit('profile.updated', 'Mise à jour du profil', $user, ['fields' => $this->changedFields($user)]);

        return back()->with('success', 'Profil mis à jour.');
    }

    public function notifications(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['notify_by_email' => $request->boolean('notify_by_email')])->save();

        return back()->with('success', 'Préférence de notification enregistrée.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], [], ['current_password' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);

        $user = $request->user();
        $user->update(['password' => $request->input('password')]);
        // Déconnexion de toutes les autres sessions
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();
        $this->audit('auth.password_changed', 'Changement du mot de passe', $user);

        return back()->with('success', 'Mot de passe modifié. Vos autres sessions ont été fermées.');
    }
}
