<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;

/**
 * Assainissement strict des logos SVG (liste blanche).
 *
 * Un SVG peut contenir du JavaScript (balises <script>, attributs on*, liens
 * javascript:, <foreignObject>…). Ce filtre ne conserve que les éléments et
 * attributs graphiques autorisés, refuse DOCTYPE/entités (XXE), convertit les
 * styles en attributs sûrs et n'accepte que des références internes (#id).
 */
final class SvgSanitizer
{
    private const ELEMENTS = [
        'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan',
        'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'title', 'desc', 'use', 'symbol',
    ];

    private const ATTRIBUTES = [
        'id', 'd', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'width', 'height', 'points',
        'viewbox', 'preserveaspectratio', 'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap',
        'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity',
        'transform', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'spreadmethod',
        'clip-path', 'clip-rule', 'clippathunits', 'mask', 'maskunits', 'font-family', 'font-size', 'font-weight', 'font-style',
        'text-anchor', 'letter-spacing', 'dominant-baseline', 'xmlns', 'version', 'href', 'xlink:href', 'xmlns:xlink', 'role', 'aria-label',
    ];

    private const SHAPES = ['path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon'];

    public static function sanitize(string $svg, bool $forAnimation = false): string
    {
        if (strlen($svg) > 512_000) {
            throw new InvalidArgumentException('Le fichier SVG est trop volumineux (500 Ko maximum).');
        }
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            throw new InvalidArgumentException('Les SVG contenant une déclaration DOCTYPE ou des entités sont refusés.');
        }

        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($svg, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $loaded || ! $doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
            throw new InvalidArgumentException('Le fichier n’est pas un SVG valide.');
        }

        self::clean($doc->documentElement, $forAnimation);

        $root = $doc->documentElement;
        if (! $root->hasAttribute('viewBox') && $root->hasAttribute('width') && $root->hasAttribute('height')) {
            $root->setAttribute('viewBox', '0 0 '.(float) $root->getAttribute('width').' '.(float) $root->getAttribute('height'));
        }

        $out = $doc->saveXML($root);

        // Contrôle final défensif.
        if (preg_match('/<script|javascript:|on[a-z]+\s*=|<foreignObject|<iframe|<embed|<object/i', $out)) {
            throw new InvalidArgumentException('Le SVG contient des éléments interdits.');
        }

        return $out;
    }

    private static function clean(DOMNode $node, bool $animate): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }
            // Liens et <switch> : le contenu graphique est conservé dans un groupe neutre.
            if ($child->nodeType === XML_ELEMENT_NODE && in_array(strtolower($child->localName), ['a', 'switch'], true)) {
                $group = $child->ownerDocument->createElementNS('http://www.w3.org/2000/svg', 'g');
                while ($child->firstChild) {
                    $group->appendChild($child->firstChild);
                }
                $node->replaceChild($group, $child);
                self::clean($group, $animate);
                continue;
            }
            if ($child->nodeType !== XML_ELEMENT_NODE || ! in_array(strtolower($child->localName), self::ELEMENTS, true)) {
                $node->removeChild($child); // commentaires, CDATA, instructions, éléments inconnus
                continue;
            }
            self::cleanAttributes($child, $animate);
            self::clean($child, $animate);
        }
        if ($node instanceof DOMElement && $node === $node->ownerDocument->documentElement) {
            self::cleanAttributes($node, false);
        }
    }

    private static function cleanAttributes(DOMElement $el, bool $animate): void
    {
        // Styles en ligne convertis en attributs autorisés.
        if ($el->hasAttribute('style')) {
            foreach (explode(';', $el->getAttribute('style')) as $decl) {
                [$prop, $value] = array_pad(array_map('trim', explode(':', $decl, 2)), 2, '');
                if ($prop !== '' && in_array(strtolower($prop), self::ATTRIBUTES, true) && ! $el->hasAttribute($prop)) {
                    $el->setAttribute(strtolower($prop), $value);
                }
            }
        }
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $value = trim($attr->nodeValue);
            $allowed = in_array($name, self::ATTRIBUTES, true);

            if ($allowed && in_array($name, ['href', 'xlink:href'], true) && ! str_starts_with($value, '#')) {
                $allowed = false; // références externes interdites
            }
            if ($allowed && preg_match('/url\s*\(/i', $value) && ! preg_match('/^url\(\s*#[\w.-]+\s*\)$/i', $value)) {
                $allowed = false;
            }
            if ($allowed && preg_match('/javascript:|expression\s*\(|@import|data:/i', $value)) {
                $allowed = false;
            }
            if (! $allowed) {
                $el->removeAttributeNode($attr);
            }
        }
        if ($animate && in_array(strtolower($el->localName), self::SHAPES, true)) {
            $el->setAttribute('pathLength', '1');
            $el->setAttribute('data-trace', '');
        }
    }
}
