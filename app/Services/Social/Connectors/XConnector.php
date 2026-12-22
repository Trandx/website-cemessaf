<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\TokenExpiredException;
use App\Services\Social\TextFormatter;
use Illuminate\Http\Client\Response;

/**
 * X (Twitter) — API v2 : POST https://api.x.com/2/tweets, OAuth 2.0 contexte utilisateur
 * (portées tweet.read tweet.write users.read offline.access). Jeton d'accès valable 2 h,
 * renouvelé automatiquement avec le refresh_token (qui change à chaque renouvellement).
 * Limite : 280 caractères, chaque lien compte pour 23.
 */
class XConnector extends AbstractConnector
{
    public function platform(): string { return 'x'; }

    public function label(): string { return 'X (Twitter)'; }

    public function icon(): string { return 'at-sign'; }

    public function capabilities(): string
    {
        return 'Publie un message de 280 caractères maximum avec le lien vers l’événement (aperçu automatique).';
    }

    public function accountField(): array
    {
        return ['label' => 'Nom du compte', 'hint' => 'Facultatif : renseigné automatiquement lors du test.', 'required' => false];
    }

    public function credentialFields(): array
    {
        return [
            'access_token' => ['label' => 'Jeton d’accès OAuth 2.0', 'secret' => true, 'required' => true],
            'refresh_token' => ['label' => 'Jeton de renouvellement', 'secret' => true, 'required' => false, 'hint' => 'Portée offline.access requise pour le renouvellement automatique.'],
            'client_id' => ['label' => 'Client ID', 'secret' => false, 'required' => false],
            'client_secret' => ['label' => 'Client Secret', 'secret' => true, 'required' => false, 'hint' => 'Pour les applications « confidentielles ».'],
        ];
    }

    public function maxLength(): int { return 280; }

    public function format(SocialPayload $payload): string
    {
        return TextFormatter::fit($payload, 280, true, 23);
    }

    private function ensureFreshToken(SocialIntegration $i): void
    {
        if ($i->token_expires_at && $i->token_expires_at->lte(now()->addMinutes(2))) {
            $this->refresh($i);
        }
    }

    public function test(SocialIntegration $i): ConnectionResult
    {
        return $this->guardTest($i, function () use ($i) {
            $this->ensureFreshToken($i);
            $user = $this->send($i, fn () => $this->http()->withToken($this->credential($i, 'access_token'))->get('https://api.x.com/2/users/me'));

            return ConnectionResult::success('Connexion réussie au compte @'.$user->json('data.username').'.', '@'.$user->json('data.username'), $i->token_expires_at);
        });
    }

    public function publish(SocialIntegration $i, SocialPayload $p): PublishResult
    {
        $this->ensureFreshToken($i);
        $call = fn () => $this->http()->withToken($this->credential($i, 'access_token'))->post('https://api.x.com/2/tweets', ['text' => $this->format($p)]);
        try {
            $response = $this->send($i, $call);
        } catch (TokenExpiredException $e) {
            if (! $this->refresh($i)) {
                throw $e;
            }
            $response = $this->send($i, $call);
        }
        $id = (string) $response->json('data.id');

        return new PublishResult($id, "https://x.com/i/web/status/{$id}", 'Publié sur X.');
    }

    public function refresh(SocialIntegration $i): ?bool
    {
        if (! $i->hasCredential('refresh_token') || ! $i->hasCredential('client_id')) {
            return null;
        }
        $request = $this->http()->asForm();
        if ($i->hasCredential('client_secret')) {
            $request = $request->withBasicAuth($i->credential('client_id'), $i->credential('client_secret'));
        }
        $response = $request->post('https://api.x.com/2/oauth2/token', [
            'grant_type' => 'refresh_token', 'refresh_token' => $i->credential('refresh_token'), 'client_id' => $i->credential('client_id'),
        ]);
        if (! $response->successful() || ! $response->json('access_token')) {
            return false;
        }
        $i->mergeCredentials(['access_token' => $response->json('access_token'), 'refresh_token' => $response->json('refresh_token')]);
        $i->token_expires_at = now()->addSeconds((int) $response->json('expires_in', 7200));
        $i->last_refreshed_at = now();
        $i->save();

        return true;
    }

    public function revoke(SocialIntegration $i): string
    {
        if (! $i->hasCredential('client_id') || ! $i->hasCredential('access_token')) {
            return 'Révocation impossible sans Client ID : retirez l’accès depuis les paramètres de X.';
        }
        $request = $this->http()->asForm();
        if ($i->hasCredential('client_secret')) {
            $request = $request->withBasicAuth($i->credential('client_id'), $i->credential('client_secret'));
        }
        $response = $request->post('https://api.x.com/2/oauth2/revoke', ['token' => $i->credential('access_token'), 'token_type_hint' => 'access_token', 'client_id' => $i->credential('client_id')]);

        return $response->successful() ? 'Jeton révoqué auprès de X.' : 'Révocation non confirmée par X.';
    }

    protected function errorMessage(Response $response): string
    {
        return (string) ($response->json('detail') ?? $response->json('errors.0.message') ?? parent::errorMessage($response));
    }
}
