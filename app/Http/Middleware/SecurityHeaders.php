<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes HTTP de sécurité et Content Security Policy (CSP) avec nonce.
 *
 * La CSP n'autorise que les ressources du site, les miniatures YouTube,
 * le lecteur youtube-nocookie.com et la carte OpenStreetMap
 * (voir config/security.php). Aucun script ou style en ligne non signé.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();
        $nonce = Vite::cspNonce();

        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('Content-Security-Policy', $this->policy($nonce), false);
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->remove('X-Powered-By');

        if (config('security.hsts') && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        $self = "'self'";
        $script = [$self, "'nonce-{$nonce}'"];
        $style = [$self, "'nonce-{$nonce}'"];
        $connect = [$self];

        // Serveur de développement Vite (rechargement à chaud) uniquement en local.
        if (app()->isLocal() && Vite::isRunningHot()) {
            $hot = rtrim((string) file_get_contents(public_path('hot')));
            $ws = preg_replace('#^http#', 'ws', $hot);
            array_push($script, $hot);
            array_push($style, $hot, "'unsafe-inline'");
            array_push($connect, $hot, $ws);
        }

        $directives = [
            'default-src' => [$self],
            'script-src' => $script,
            'style-src' => $style,
            'img-src' => array_merge([$self, 'data:', 'blob:'], config('security.csp.img', [])),
            'font-src' => [$self],
            'connect-src' => $connect,
            'frame-src' => array_merge([$self], config('security.csp.frame', [])), // 'self' : aperçu du thème dans l'administration
            'media-src' => [$self],
            'object-src' => ["'none'"],
            'base-uri' => [$self],
            'form-action' => [$self],
            'frame-ancestors' => [$self],
        ];

        $policy = collect($directives)->map(fn ($v, $k) => $k.' '.implode(' ', $v))->implode('; ');

        return app()->isProduction() ? $policy.'; upgrade-insecure-requests' : $policy;
    }
}
