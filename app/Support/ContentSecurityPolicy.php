<?php

namespace App\Support;

use App\Services\Storage\StorageManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Vite;

/**
 * Construction de la Content Security Policy.
 *
 * Sources (config/security.php › csp), dans cet ordre :
 *   1. listes par directive de la configuration (frame, img, media, connect, font) ;
 *   2. domaines ajoutés dans l'administration (Site web › Sécurité) ;
 *   3. origines des disques de stockage distants actifs (RustFS/S3/CDN) pour img-src et media-src.
 * Toute valeur est normalisée en origine (schéma://hôte[:port]) ou mot-clé CSP ;
 * les valeurs invalides sont ignorées.
 */
final class ContentSecurityPolicy
{
    public const KEYWORDS = ["'self'", "'none'", 'data:', 'blob:'];

    public const ADMIN_DIRECTIVES = ['frame' => 'frame-src', 'img' => 'img-src', 'media' => 'media-src', 'connect' => 'connect-src'];

    public static function build(string $nonce): string
    {
        $self = "'self'";
        $script = [$self, "'nonce-{$nonce}'"];
        $style = [$self, "'nonce-{$nonce}'"];
        $connect = self::sources('connect', [$self]);

        // Serveur de développement Vite (rechargement à chaud) uniquement en local.
        if (app()->isLocal() && Vite::isRunningHot()) {
            $hot = rtrim((string) file_get_contents(public_path('hot')));
            $ws = preg_replace('#^http#', 'ws', $hot);
            array_push($script, $hot);
            array_push($style, $hot, "'unsafe-inline'");
            array_push($connect, $hot, $ws);
        }

        $storage = self::storageOrigins();
        $directives = [
            'default-src' => [$self],
            'script-src' => $script,
            'style-src' => $style,
            'img-src' => self::unique([...self::sources('img', [$self, 'data:', 'blob:']), ...$storage]),
            'font-src' => self::sources('font', [$self]),
            'connect-src' => self::unique($connect),
            'frame-src' => self::sources('frame', [$self]), // 'self' : aperçu du thème dans l'administration
            'media-src' => self::unique([...self::sources('media', [$self, 'blob:']), ...$storage]),
            'object-src' => ["'none'"],
            'base-uri' => [$self],
            'form-action' => [$self],
            'frame-ancestors' => [$self],
        ];

        $policy = collect($directives)->map(fn ($v, $k) => $k.' '.implode(' ', $v))->implode('; ');

        return app()->isProduction() ? $policy.'; upgrade-insecure-requests' : $policy;
    }

    /** @return list<string> */
    public static function sources(string $key, array $base = []): array
    {
        $configured = (array) config("security.csp.$key", []);
        $admin = preg_split('/[\s,]+/', (string) Settings::get('csp_extra_'.$key, ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return self::unique([...$base, ...array_map([self::class, 'normalize'], [...$configured, ...$admin])]);
    }

    /** Mot-clé CSP, ou origine normalisée ; null si la valeur n'est pas utilisable. */
    public static function normalize(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (in_array($value, self::KEYWORDS, true)) {
            return $value;
        }
        if (preg_match('#^https://\*\.[a-z0-9.-]+$#i', $value)) {
            return strtolower($value); // sous-domaines : https://*.exemple.com
        }

        return StorageManager::origin($value);
    }

    /** Validation d'une saisie de l'administration : origines https uniquement. */
    public static function isValidAdminSource(string $value): bool
    {
        return (bool) preg_match('#^https://(\*\.)?[a-z0-9-]+(\.[a-z0-9-]+)+(:\d{2,5})?/?$#i', trim($value));
    }

    /** @return list<string> */
    private static function storageOrigins(): array
    {
        return Cache::remember('csp.storage-origins', 600, fn () => app(StorageManager::class)->origins());
    }

    public static function flush(): void
    {
        Cache::forget('csp.storage-origins');
    }

    /** @return list<string> */
    private static function unique(array $values): array
    {
        return array_values(array_unique(array_filter($values)));
    }
}
