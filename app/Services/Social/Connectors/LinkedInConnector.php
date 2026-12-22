<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\TokenExpiredException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;

/**
 * Page entreprise LinkedIn — API Posts (REST, versionnée) :
 * POST https://api.linkedin.com/rest/posts, contenu « article » (lien vers l'événement).
 * Jeton OAuth 2.0 (w_organization_social) ; renouvellement par refresh_token si l'application y est éligible.
 */
class LinkedInConnector extends AbstractConnector
{
    public function platform(): string { return 'linkedin'; }

    public function label(): string { return 'LinkedIn'; }

    public function icon(): string { return 'briefcase'; }

    public function capabilities(): string
    {
        return 'Publie sur une page entreprise LinkedIn : texte et carte de lien vers l’événement.';
    }

    public function accountField(): array
    {
        return ['label' => 'Identifiant de l’organisation', 'hint' => 'Nombre visible dans l’URL d’administration de la page (linkedin.com/company/123456/admin) ou URN urn:li:organization:123456.', 'required' => true];
    }

    public function credentialFields(): array
    {
        return [
            'access_token' => ['label' => 'Jeton d’accès OAuth 2.0', 'secret' => true, 'required' => true, 'hint' => 'Portée w_organization_social ; l’utilisateur doit être administrateur de la page.'],
            'refresh_token' => ['label' => 'Jeton de renouvellement', 'secret' => true, 'required' => false],
            'client_id' => ['label' => 'Client ID', 'secret' => false, 'required' => false],
            'client_secret' => ['label' => 'Client Secret', 'secret' => true, 'required' => false],
        ];
    }

    public function maxLength(): int { return 3000; }

    private function urn(SocialIntegration $i): string
    {
        $id = $this->account($i);

        return str_starts_with($id, 'urn:li:') ? $id : 'urn:li:organization:'.preg_replace('/\D/', '', $id);
    }

    private function api(SocialIntegration $i)
    {
        return $this->http()->withToken($this->credential($i, 'access_token'))->withHeaders([
            'LinkedIn-Version' => config('social.linkedin.api_version'),
            'X-Restli-Protocol-Version' => '2.0.0',
        ]);
    }

    public function test(SocialIntegration $i): ConnectionResult
    {
        return $this->guardTest($i, function () use ($i) {
            $orgId = Str::afterLast($this->urn($i), ':');
            $org = $this->send($i, fn () => $this->api($i)->get("https://api.linkedin.com/rest/organizations/{$orgId}"));
            $name = $org->json('localizedName') ?? $org->json('vanityName') ?? 'organisation '.$orgId;

            return ConnectionResult::success("Connexion réussie à la page « {$name} ».", $name, $i->token_expires_at);
        });
    }

    public function publish(SocialIntegration $i, SocialPayload $p): PublishResult
    {
        $call = fn () => $this->api($i)->post('https://api.linkedin.com/rest/posts', [
            'author' => $this->urn($i),
            'commentary' => $this->escapeCommentary($this->format($p)),
            'visibility' => 'PUBLIC',
            'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []],
            'content' => ['article' => ['source' => $p->url, 'title' => Str::limit($p->title, 200, ''), 'description' => Str::limit($p->summary, 250)]],
            'lifecycleState' => 'PUBLISHED',
            'isReshareDisabledByAuthor' => false,
        ]);

        try {
            $response = $this->send($i, $call);
        } catch (TokenExpiredException $e) {
            if (! $this->refresh($i)) {
                throw $e;
            }
            $response = $this->send($i, $call);
        }
        $urn = (string) ($response->header('x-restli-id') ?: $response->json('id'));

        return new PublishResult($urn, 'https://www.linkedin.com/feed/update/'.$urn.'/', 'Publié sur LinkedIn.');
    }

    /** Le champ « commentary » utilise une syntaxe réservée : ces caractères doivent être échappés. */
    private function escapeCommentary(string $text): string
    {
        return preg_replace('/([\\\\|{}@\[\]()<>#*_~])/', '\\\\$1', $text);
    }

    public function refresh(SocialIntegration $i): ?bool
    {
        if (! $i->hasCredential('refresh_token') || ! $i->hasCredential('client_id') || ! $i->hasCredential('client_secret')) {
            return null;
        }
        $response = $this->http()->asForm()->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $i->credential('refresh_token'),
            'client_id' => $i->credential('client_id'),
            'client_secret' => $i->credential('client_secret'),
        ]);
        if (! $response->successful() || ! $response->json('access_token')) {
            return false;
        }
        $i->mergeCredentials(['access_token' => $response->json('access_token'), 'refresh_token' => $response->json('refresh_token')]);
        $i->token_expires_at = now()->addSeconds((int) $response->json('expires_in', 5184000));
        $i->last_refreshed_at = now();
        $i->save();

        return true;
    }

    public function revoke(SocialIntegration $i): string
    {
        if (! $i->hasCredential('client_id') || ! $i->hasCredential('client_secret') || ! $i->hasCredential('access_token')) {
            return 'Révocation impossible sans Client ID et Client Secret : retirez l’accès depuis LinkedIn.';
        }
        $response = $this->http()->asForm()->post('https://www.linkedin.com/oauth/v2/revoke', [
            'client_id' => $i->credential('client_id'), 'client_secret' => $i->credential('client_secret'), 'token' => $i->credential('access_token'),
        ]);

        return $response->successful() ? 'Jeton révoqué auprès de LinkedIn.' : 'Révocation non confirmée par LinkedIn.';
    }

    protected function errorMessage(Response $response): string
    {
        return (string) ($response->json('message') ?? parent::errorMessage($response));
    }
}
