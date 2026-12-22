<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Assainissement du HTML produit par le rendu Markdown (défense en profondeur).
 *
 * Le Markdown reste la source de vérité ; le HTML n'est jamais stocké. Après le rendu
 * (HTML brut déjà supprimé par CommonMark), ce filtre ne conserve qu'une liste blanche
 * de balises et d'attributs, et n'accepte que des URL sûres (https, mailto, tel,
 * chemins du site). Tout le reste est retiré, contenu textuel conservé.
 */
final class HtmlSanitizer
{
    private const TAGS = [
        'p' => [], 'br' => [], 'hr' => [], 'h2' => ['id'], 'h3' => ['id'], 'h4' => ['id'], 'h5' => [], 'h6' => [],
        'strong' => [], 'em' => [], 'del' => [], 's' => [], 'sup' => [], 'sub' => [], 'code' => ['class'], 'pre' => [],
        'blockquote' => [], 'ul' => [], 'ol' => ['start'], 'li' => [], 'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'loading', 'decoding'], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['align', 'scope'], 'td' => ['align'], 'input' => ['type', 'checked', 'disabled'], 'div' => ['class'],
    ];

    /** Balises supprimées avec leur contenu. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'textarea', 'select', 'button', 'svg', 'math', 'template', 'noscript'];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><div id="wx-root">'.$html.'</div>', LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('wx-root') ?? $doc->documentElement;
        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }
            if ($tag === 'h1') {
                $child = self::rename($child, 'h2'); // un seul h1 par page : celui du gabarit
                $tag = 'h2';
            }
            if (! array_key_exists($tag, self::TAGS)) {
                self::walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child); // balise retirée, contenu conservé
                }
                $node->removeChild($child);

                continue;
            }
            self::filterAttributes($child, $tag);
            if ($tag === 'input' && $child->getAttribute('type') !== 'checkbox') {
                $node->removeChild($child);

                continue;
            }
            self::walk($child);
        }
    }

    private static function filterAttributes(DOMElement $el, string $tag): void
    {
        $allowed = self::TAGS[$tag];
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);
            $keep = in_array($name, $allowed, true) && match ($name) {
                'href' => self::safeUrl($value, ['http', 'https', 'mailto', 'tel']),
                'src' => self::safeUrl($value, ['https', 'http']),
                'class' => (bool) preg_match('/^(language-[a-z0-9+#-]{1,30}|table-scroll)$/i', $value),
                'align' => in_array($value, ['left', 'center', 'right'], true),
                'target' => $value === '_blank',
                'rel' => (bool) preg_match('/^[a-z ]+$/', $value),
                'type' => $value === 'checkbox',
                'start' => ctype_digit($value),
                'loading' => $value === 'lazy',
                'decoding' => $value === 'async',
                default => true,
            };
            if (! $keep) {
                $el->removeAttribute($attr->name);
            }
        }
        if ($tag === 'img') {
            if (! $el->hasAttribute('src')) {
                $el->parentNode?->removeChild($el);

                return;
            }
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('decoding', 'async');
            if (! $el->hasAttribute('alt')) {
                $el->setAttribute('alt', '');
            }
        }
        if ($tag === 'input') {
            $el->setAttribute('disabled', 'disabled');
        }
    }

    /** URL absolue au schéma autorisé, chemin du site (/…) ou ancre (#…). */
    public static function safeUrl(string $url, array $schemes): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1f]/', $url)) {
            return false;
        }
        if (str_starts_with($url, '#') || (str_starts_with($url, '/') && ! str_starts_with($url, '//'))) {
            return true;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, $schemes, true)) {
            return false;
        }
        // http:// accepté seulement pour le site lui-même (images servies par l'application en local).
        if ($scheme === 'http') {
            return parse_url($url, PHP_URL_HOST) === parse_url((string) config('app.url'), PHP_URL_HOST);
        }

        return true;
    }

    private static function rename(DOMElement $el, string $tag): DOMElement
    {
        $new = $el->ownerDocument->createElement($tag);
        while ($el->firstChild) {
            $new->appendChild($el->firstChild);
        }
        $el->parentNode->replaceChild($new, $el);

        return $new;
    }
}
