<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Contracts\SocialConnector;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\PublishException;
use App\Services\Social\Exceptions\TemporaryPublishException;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\Redactor;
use App\Services\Social\TextFormatter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Socle commun : client HTTP, traduction des erreurs en exceptions typées
 * (temporaire / définitive / jeton expiré) et masquage des secrets.
 */
abstract class AbstractConnector implements SocialConnector
{
    public function isAutomatic(): bool
    {
        return true;
    }

    public function settingFields(): array
    {
        return [];
    }

    public function format(SocialPayload $payload): string
    {
        return TextFormatter::fit($payload, $this->maxLength());
    }

    public function refresh(SocialIntegration $integration): ?bool
    {
        return null; // non pris en charge par défaut
    }

    public function revoke(SocialIntegration $integration): string
    {
        return 'La plateforme ne propose pas de révocation par API : révoquez l’accès depuis son interface.';
    }

    protected function http(?int $timeout = null): PendingRequest
    {
        return Http::timeout($timeout ?? config('social.http_timeout'))
            ->connectTimeout(10)
            ->acceptJson()
            ->withUserAgent('Web-X-CMS/1.0');
    }

    protected function credential(SocialIntegration $i, string $key): string
    {
        $value = $i->credential($key);
        if ($value === null) {
            throw new PublishException('Information d’authentification manquante : '.($this->credentialFields()[$key]['label'] ?? $key).'.');
        }

        return $value;
    }

    protected function account(SocialIntegration $i): string
    {
        if (blank($i->account_id)) {
            throw new PublishException($this->accountField()['label'].' non renseigné(e).');
        }

        return (string) $i->account_id;
    }

    /**
     * Exécute un appel HTTP et convertit les erreurs réseau en erreurs temporaires.
     *
     * @param  callable(): Response  $call
     */
    protected function send(SocialIntegration $i, callable $call): Response
    {
        try {
            $response = $call();
        } catch (ConnectionException $e) {
            throw new TemporaryPublishException('Plateforme injoignable : '.Redactor::clean($e->getMessage(), $i->secretValues()));
        }
        if ($response->successful()) {
            return $response;
        }
        $this->fail($i, $response);
    }

    /** Analyse une réponse en erreur et lève l'exception adaptée. */
    protected function fail(SocialIntegration $i, Response $response): never
    {
        $status = $response->status();
        $message = Redactor::clean($this->errorMessage($response), $i->secretValues());

        if ($this->isTokenError($response)) {
            throw new TokenExpiredException("Authentification refusée ({$status}) : {$message}", $status);
        }
        if ($status === 429 || $status >= 500 || $this->isRateLimit($response)) {
            $retry = (int) ($response->header('Retry-After') ?: 0) ?: null;
            throw new TemporaryPublishException("Erreur temporaire ({$status}) : {$message}", $status, $retry);
        }
        throw new PublishException("Refus de la plateforme ({$status}) : {$message}", $status);
    }

    protected function errorMessage(Response $response): string
    {
        $json = $response->json();

        return (string) (data_get($json, 'error.message') ?? data_get($json, 'message') ?? data_get($json, 'detail')
            ?? data_get($json, 'description') ?? data_get($json, 'title') ?? mb_substr($response->body(), 0, 300));
    }

    protected function isTokenError(Response $response): bool
    {
        return $response->status() === 401;
    }

    protected function isRateLimit(Response $response): bool
    {
        return false;
    }

    /** Test générique sous forme de résultat (jamais d'exception vers l'interface). */
    protected function guardTest(SocialIntegration $i, callable $test): ConnectionResult
    {
        try {
            return $test();
        } catch (TokenExpiredException $e) {
            return ConnectionResult::failure($e->getMessage(), true);
        } catch (PublishException $e) {
            return ConnectionResult::failure($e->getMessage());
        }
    }
}
