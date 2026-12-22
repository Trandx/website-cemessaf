<?php

use Illuminate\Contracts\Encryption\DecryptException;

if (! function_exists('decrypt_safe')) {
    /** Déchiffre une valeur sans lever d'exception (retourne null si invalide). */
    function decrypt_safe(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return decrypt($value);
        } catch (DecryptException) {
            return null;
        }
    }
}

if (! function_exists('fr_typo')) {
    /** Typographie française : espace insécable avant « : ; ? ! » et à l'intérieur des guillemets. */
    function fr_typo(?string $text): string
    {
        $text = (string) $text;
        $text = preg_replace('/\s+([:;?!»])/u', "\u{202F}$1", $text);

        return preg_replace('/«\s+/u', "«\u{202F}", $text);
    }
}

if (! function_exists('tel_link')) {
    function tel_link(string $phone): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', $phone);
    }
}
