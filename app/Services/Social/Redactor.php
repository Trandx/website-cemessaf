<?php

namespace App\Services\Social;

/**
 * Masque toute valeur secrète (jetons, clés) dans un texte avant de l'enregistrer
 * ou de l'afficher : messages d'erreur des API, journaux.
 */
final class Redactor
{
    private const PATTERNS = [
        '/(access_token|refresh_token|client_secret|token|secret|key)=([^&\s"\']+)/i' => '$1=[masqué]',
        '/Bearer\s+[A-Za-z0-9\-\._~\+\/]+=*/i' => 'Bearer [masqué]',
        '/bot\d{5,}:[A-Za-z0-9_-]{20,}/' => 'bot[masqué]',
        '/EAA[A-Za-z0-9]{20,}/' => '[jeton masqué]',
    ];

    /** @param list<string> $secrets */
    public static function clean(?string $text, array $secrets = [], int $limit = 950): string
    {
        $text = (string) $text;
        foreach ($secrets as $secret) {
            if ($secret !== '') {
                $text = str_replace($secret, '[masqué]', $text);
            }
        }
        $text = preg_replace(array_keys(self::PATTERNS), array_values(self::PATTERNS), $text) ?? $text;

        return $limit > 0 ? mb_strimwidth($text, 0, $limit, '…') : $text;
    }
}
