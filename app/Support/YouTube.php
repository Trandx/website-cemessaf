<?php

namespace App\Support;

/**
 * Extraction de l'identifiant d'une vidéo YouTube à partir d'une URL
 * (watch, youtu.be, embed, shorts, live) ou d'un identifiant brut.
 */
final class YouTube
{
    private const ID = '[A-Za-z0-9_-]{11}';

    public static function extractId(?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }

        if (preg_match('/^'.self::ID.'$/', $input)) {
            return $input;
        }

        $parts = parse_url($input);
        if (! $parts || empty($parts['host'])) {
            return null;
        }

        $host = strtolower(preg_replace('/^(www\.|m\.|music\.)/', '', $parts['host']));
        $path = $parts['path'] ?? '';

        if ($host === 'youtu.be' && preg_match('#^/('.self::ID.')#', $path, $m)) {
            return $m[1];
        }

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            if (isset($query['v']) && preg_match('/^'.self::ID.'$/', $query['v'])) {
                return $query['v'];
            }
            if (preg_match('#^/(?:embed|shorts|live|v)/('.self::ID.')#', $path, $m)) {
                return $m[1];
            }
        }

        return null;
    }
}
