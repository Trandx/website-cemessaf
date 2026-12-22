<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Data\ConnectionResult;
use App\Services\Social\Data\PublishResult;
use App\Services\Social\Data\SocialPayload;
use App\Services\Social\TextFormatter;

/**
 * Partage assisté : pour les plateformes sans API de publication exploitable,
 * Web-X prépare le texte et un lien ; l'administrateur finalise la publication.
 */
abstract class ShareConnector extends AbstractConnector
{
    public function isAutomatic(): bool
    {
        return false;
    }

    public function credentialFields(): array
    {
        return [];
    }

    public function maxLength(): int
    {
        return 2200;
    }

    abstract protected function shareUrl(SocialIntegration $i, SocialPayload $p): string;

    public function test(SocialIntegration $i): ConnectionResult
    {
        return ConnectionResult::success('Partage assisté : aucune connexion à tester.');
    }

    public function publish(SocialIntegration $i, SocialPayload $p): PublishResult
    {
        return PublishResult::manual($this->shareUrl($i, $p), 'Partage assisté : ouvrez le lien, publiez, puis marquez la diffusion comme publiée.');
    }

    public function revoke(SocialIntegration $i): string
    {
        return 'Aucun accès à révoquer (partage assisté).';
    }

    protected function text(SocialPayload $p): string
    {
        return TextFormatter::fit($p, $this->maxLength());
    }
}
