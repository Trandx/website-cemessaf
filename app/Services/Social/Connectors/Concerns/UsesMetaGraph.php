<?php

namespace App\Services\Social\Connectors\Concerns;

use App\Models\SocialIntegration;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;

/**
 * API Graph de Meta (Facebook, Instagram, WhatsApp Cloud API).
 * Codes d'erreur : 190 = jeton invalide ou expiré ; 4, 17, 32, 613, 80001… = limitation de débit.
 */
trait UsesMetaGraph
{
    protected function graph(string $path = ''): string
    {
        return 'https://graph.facebook.com/'.config('social.meta.graph_version').'/'.ltrim($path, '/');
    }

    protected function isTokenError(Response $response): bool
    {
        return in_array((int) $response->json('error.code'), [190, 102, 463, 467], true) || $response->status() === 401;
    }

    protected function isRateLimit(Response $response): bool
    {
        return in_array((int) $response->json('error.code'), [4, 17, 32, 613, 80001, 80004, 130429, 131048, 131056], true)
            || (bool) $response->json('error.is_transient');
    }

    /** Date d'expiration du jeton via /debug_token (nécessite l'ID et la clé secrète de l'application). */
    protected function tokenExpiry(SocialIntegration $i, string $token): ?Carbon
    {
        if (! $i->hasCredential('app_id') || ! $i->hasCredential('app_secret')) {
            return null;
        }
        $response = $this->http()->get($this->graph('debug_token'), [
            'input_token' => $token,
            'access_token' => $i->credential('app_id').'|'.$i->credential('app_secret'),
        ]);
        $expires = (int) $response->json('data.expires_at');

        return $expires > 0 ? Carbon::createFromTimestamp($expires) : null;
    }

    /** Révocation des autorisations accordées à l'application. */
    protected function revokeMeta(SocialIntegration $i, string $tokenKey): string
    {
        if (! $i->hasCredential($tokenKey)) {
            return 'Aucun jeton à révoquer.';
        }
        $response = $this->http()->delete($this->graph('me/permissions'), ['access_token' => $i->credential($tokenKey)]);

        return $response->successful()
            ? 'Autorisations révoquées auprès de Meta.'
            : 'Révocation non confirmée par Meta : retirez l’application depuis les paramètres de la page ou du Business Manager.';
    }
}
