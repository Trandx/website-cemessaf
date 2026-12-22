<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Conversion Markdown → HTML sécurisée.
 *
 * - le HTML brut saisi par les rédacteurs est supprimé ;
 * - les liens « javascript: », « data: »… sont neutralisés ;
 * - les liens externes s'ouvrent avec rel="noopener noreferrer".
 */
final class Markdown
{
    public static function toHtml(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        // Liens externes : nouvel onglet sécurisé.
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return preg_replace_callback('/<a href="(https?:\/\/[^"]+)"/i', function ($m) use ($host) {
            $linkHost = parse_url(html_entity_decode($m[1]), PHP_URL_HOST);
            if ($linkHost && $linkHost !== $host) {
                return '<a href="'.$m[1].'" target="_blank" rel="noopener noreferrer"';
            }

            return $m[0];
        }, $html) ?? $html;
    }

    public static function excerpt(?string $markdown, int $limit = 180): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(self::toHtml($markdown)))), $limit);
    }
}
