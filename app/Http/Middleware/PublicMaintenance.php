<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maintenance du site public (CMS › Système) : les visiteurs reçoivent la page 503,
 * l'administration et les webhooks restent accessibles ; les utilisateurs connectés
 * à l'administration continuent de voir le site pour le vérifier.
 */
class PublicMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Settings::bool('public_maintenance')
            || $request->is('admin', 'admin/*', 'webhooks/*', 'up', 'build/*')
            || $request->user()?->is_active) {
            return $next($request);
        }

        return response()->view('errors.503', [], 503)->header('Retry-After', '600');
    }
}
