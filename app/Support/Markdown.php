<?php

namespace App\Support;

use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

/**
 * Markdown → HTML sécurisé, format unique des descriptions éditoriales du CMS.
 *
 * Syntaxe : CommonMark + GitHub Flavored Markdown (titres, paragraphes, listes,
 * listes de tâches, liens, images, citations, tableaux, emphases, texte barré,
 * blocs de code). Le Markdown est la seule forme stockée ; le HTML est produit à
 * l'affichage puis assaini :
 *   1. CommonMark supprime le HTML brut et neutralise les liens dangereux ;
 *   2. HtmlSanitizer applique une liste blanche de balises, d'attributs et d'URL.
 */
final class Markdown
{
    private static ?MarkdownConverter $converter = null;

    public static function toHtml(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        $html = (string) self::converter()->convert($markdown);
        $html = HtmlSanitizer::clean($html);

        // Tableaux : défilement horizontal sur petit écran.
        $html = preg_replace(['#<table>#', '#</table>#'], ['<div class="table-scroll"><table>', '</table></div>'], $html) ?? $html;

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

    private static function converter(): MarkdownConverter
    {
        if (self::$converter) {
            return self::$converter;
        }
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'max_delimiters_per_line' => 1000,
            'table' => ['wrap' => ['enabled' => false], 'alignment_attributes' => ['left' => ['align' => 'left'], 'center' => ['align' => 'center'], 'right' => ['align' => 'right']]],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);

        return self::$converter = new MarkdownConverter($environment);
    }
}
