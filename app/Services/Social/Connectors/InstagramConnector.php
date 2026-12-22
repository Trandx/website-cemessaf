<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Connectors\Concerns\UsesMetaGraph;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\Exceptions\PublishException;
use App\Services\Social\Exceptions\TemporaryPublishException;
use App\Services\Social\TextFormatter;

/**
 * Compte Instagram professionnel — API Graph (publication de contenu) en deux étapes :
 * 1) POST /{ig-user-id}/media (image_url JPEG publique + légende) ; 2) POST /{ig-user-id}/media_publish.
 * Instagram exige une image : sans image principale, la diffusion échoue avec un message explicite.
 */
class InstagramConnector extends AbstractConnector
{
    use UsesMetaGraph;

    public function platform(): string { return 'instagram'; }

    public function label(): string { return 'Instagram'; }

    public function icon(): string { return 'camera'; }

    public function capabilities(): string
    {
        return 'Publie l’image principale avec une légende sur un compte Instagram professionnel. Image obligatoire ; les liens ne sont pas cliquables dans les légendes.';
    }

    public function accountField(): array
    {
        return ['label' => 'Identifiant du compte Instagram professionnel', 'hint' => 'ID « instagram_business_account » relié à la page Facebook.', 'required' => true];
    }

    public function credentialFields(): array
    {
        return [
            'access_token' => ['label' => 'Jeton d’accès', 'secret' => true, 'required' => true, 'hint' => 'Autorisations instagram_basic et instagram_content_publish.'],
            'app_id' => ['label' => 'ID de l’application Meta', 'secret' => false, 'required' => false],
            'app_secret' => ['label' => 'Clé secrète de l’application', 'secret' => true, 'required' => false],
        ];
    }

    public function maxLength(): int { return 2200; }

    public function format(SocialPayload $payload): string
    {
        return TextFormatter::fit($payload, $this->maxLength());
    }

    public function test(SocialIntegration $i): ConnectionResult
    {
        return $this->guardTest($i, function () use ($i) {
            $token = $this->credential($i, 'access_token');
            $account = $this->send($i, fn () => $this->http()->get($this->graph($this->account($i)), ['fields' => 'id,username', 'access_token' => $token]));

            return ConnectionResult::success('Connexion réussie au compte @'.$account->json('username').'.', '@'.$account->json('username'), $this->tokenExpiry($i, $token));
        });
    }

    public function publish(SocialIntegration $i, SocialPayload $p): PublishResult
    {
        if (! $p->imageUrl) {
            throw new PublishException('Instagram exige une image : ajoutez une image principale à l’événement.');
        }
        $token = $this->credential($i, 'access_token');
        $account = $this->account($i);

        $container = $this->send($i, fn () => $this->http()->asForm()->post($this->graph("$account/media"), [
            'image_url' => $p->imageUrl, 'caption' => $this->format($p), 'access_token' => $token,
        ]))->json('id');

        $published = $this->send($i, fn () => $this->http()->asForm()->post($this->graph("$account/media_publish"), [
            'creation_id' => $container, 'access_token' => $token,
        ]));
        $mediaId = (string) $published->json('id');
        if ($mediaId === '') {
            throw new TemporaryPublishException('Le média est encore en cours de traitement par Instagram.');
        }
        $permalink = $this->http()->get($this->graph($mediaId), ['fields' => 'permalink', 'access_token' => $token])->json('permalink');

        return new PublishResult($mediaId, $permalink, 'Publié sur Instagram.');
    }

    public function revoke(SocialIntegration $i): string
    {
        return $this->revokeMeta($i, 'access_token');
    }
}
