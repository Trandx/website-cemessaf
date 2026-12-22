<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contrôles appliqués à toutes les pages authentifiées du back-office :
 *  - déconnexion immédiate d'un compte désactivé ;
 *  - obligation d'activer la double authentification (si configurée) ;
 *  - interdiction de mise en cache des pages d'administration.
 */
class AdminSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => 'Votre compte est désactivé.']);
        }

        if (config('security.require_2fa_for_admins')
            && $user->isAtLeast(Role::Admin)
            && ! $user->hasTwoFactorEnabled()
            && ! $request->routeIs('admin.profile.*', 'admin.logout')) {
            return redirect()->route('admin.profile.edit')
                ->with('warning', "Activez l'authentification à deux facteurs pour accéder à l'administration.");
        }

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
