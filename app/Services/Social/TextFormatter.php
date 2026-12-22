<?php

namespace App\Services\Social;

use App\Services\Social\Data\SocialPayload;
use Illuminate\Support\Str;

/**
 * Adaptation des textes aux contraintes des plateformes : longueur maximale,
 * lien toujours conservé, coupure propre sur un mot.
 */
final class TextFormatter
{
    /** Texte par défaut d'un événement. */
    public static function default(SocialPayload $p): string
    {
        $lines = [$p->title];
        if ($date = $p->dateLine()) {
            $lines[] = 'Date : '.$date;
        }
        if ($p->location) {
            $lines[] = 'Lieu : '.$p->location;
        }

        return implode("\n", $lines)."\n\n".trim($p->summary);
    }

    /**
     * Construit le texte final : texte personnalisé ou par défaut, tronqué pour
     * tenir dans $max caractères en gardant le lien (comptant $urlWeight caractères).
     */
    public static function fit(SocialPayload $p, int $max, bool $withUrl = true, ?int $urlWeight = null): string
    {
        $body = trim($p->customText ?? self::default($p));
        $suffix = $withUrl && ! str_contains($body, $p->url) ? "\n\n".$p->url : '';
        $suffixLength = $suffix === '' ? 0 : 2 + ($urlWeight ?? mb_strlen($p->url));
        $budget = $max - $suffixLength;

        if (mb_strlen($body) > $budget) {
            $body = rtrim(Str::limit($body, max(1, $budget - 1), ''));
            $cut = mb_strrpos($body, ' ');
            if ($cut !== false && $cut > $budget * 0.6) {
                $body = mb_substr($body, 0, $cut);
            }
            $body = rtrim($body, " ,;:.\n").'…';
        }

        return $body.$suffix;
    }

    /** Paramètre de modèle WhatsApp : ni saut de ligne, ni tabulation, ni plus de 4 espaces consécutifs. */
    public static function whatsappParam(string $value, int $max = 200): string
    {
        $value = preg_replace('/[\r\n\t]+/', ' ', $value);
        $value = preg_replace('/ {4,}/', '   ', $value);

        return Str::limit(trim($value), $max, '…');
    }
}
