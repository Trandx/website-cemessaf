<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

/**
 * Mandataires de confiance lus dans config/security.php (TRUSTED_PROXIES),
 * afin que l'adresse IP réelle du visiteur soit utilisée par la limitation
 * de débit et la journalisation lorsque le site est derrière un proxy inverse.
 */
class TrustProxies extends Middleware
{
    protected function proxies()
    {
        $value = config('security.trusted_proxies');
        if (! $value) {
            return null;
        }

        return $value === '*' ? '*' : array_map('trim', explode(',', $value));
    }
}
