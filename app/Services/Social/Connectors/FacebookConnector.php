<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Connectors\Concerns\UsesMetaGraph;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\TextFormatter;

/**
 * Page Facebook — API Graph : /{page-id}/photos (avec image) ou /{page-id}/feed (texte + lien).
 * Jeton : jeton d'accès de PAGE (pages_manage_posts, pages_read_engagement).
 */
class FacebookConnector extends AbstractConnector
{
    use UsesMetaGraph;

    public function platform(): string { return 'facebook'; }

    public function label(): string { return 'Facebook'; }

    public function icon(): string { return 'thumbs-up'; }

    public function capabilities(): string
    {
        return 'Publie sur une page Facebook : texte, lien vers l’événement et image principale.';
    }

    public function accountField(): array
    {
        return ['label' => 'Identifiant de la page', 'hint' => 'Page Facebook › À propos › Transparence de la page, ou Meta Business Suite.', 'required' => true];
    }

    public function credentialFields(): array
    {
        return [
            'page_access_token' => ['label' => 'Jeton d’accès de la page', 'secret' => true, 'required' => true, 'hint' => 'Jeton de page longue durée (autorisations pages_manage_posts et pages_read_engagement).'],
            'app_id' => ['label' => 'ID de l’application Meta', 'secret' => false, 'required' => false, 'hint' => 'Facultatif : permet de connaître la date d’expiration du jeton.'],
            'app_secret' => ['label' => 'Clé secrète de l’application', 'secret' => true, 'required' => false, 'hint' => 'Facultatif : vérification des webhooks et de l’expiration du jeton.'],
        ];
    }

    public function maxLength(): int { return 5000; }

    public function format(SocialPayload $payload): string
    {
        return TextFormatter::fit($payload, $this->maxLength());
    }

    public function test(SocialIntegration $i): ConnectionResult
    {
        return $this->guardTest($i, function () use ($i) {
            $token = $this->credential($i, 'page_access_token');
            $page = $this->send($i, fn () => $this->http()->get($this->graph($this->account($i)), ['fields' => 'id,name', 'access_token' => $token]));

            return ConnectionResult::success('Connexion réussie à la page « '.$page->json('name').' ».', $page->json('name'), $this->tokenExpiry($i, $token));
        });
    }

    public function publish(SocialIntegration $i, SocialPayload $p): PublishResult
    {
        $token = $this->credential($i, 'page_access_token');
        $page = $this->account($i);
        $text = $this->format($p);

        $response = $p->imageUrl
            ? $this->send($i, fn () => $this->http()->asForm()->post($this->graph("$page/photos"), ['url' => $p->imageUrl, 'message' => $text, 'published' => 'true', 'access_token' => $token]))
            : $this->send($i, fn () => $this->http()->asForm()->post($this->graph("$page/feed"), ['message' => $text, 'link' => $p->url, 'access_token' => $token]));

        $id = (string) ($response->json('post_id') ?? $response->json('id'));

        return new PublishResult($id, 'https://www.facebook.com/'.$id, 'Publié sur la page Facebook.');
    }

    public function revoke(SocialIntegration $i): string
    {
        return $this->revokeMeta($i, 'page_access_token');
    }
}
