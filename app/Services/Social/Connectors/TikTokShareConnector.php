<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Data\SocialPayload;

/** TikTok : publication réservée aux vidéos via une application auditée ; Web-X propose un partage assisté. */
class TikTokShareConnector extends ShareConnector
{
    public function platform(): string { return 'tiktok'; }

    public function label(): string { return 'TikTok (partage assisté)'; }

    public function icon(): string { return 'music'; }

    public function capabilities(): string
    {
        return 'Prépare la légende et ouvre la page de téléversement TikTok (la publication par API exige une application auditée par TikTok).';
    }

    public function accountField(): array
    {
        return ['label' => 'Nom du compte', 'hint' => 'Facultatif, à titre indicatif.', 'required' => false];
    }

    protected function shareUrl(SocialIntegration $i, SocialPayload $p): string
    {
        return 'https://www.tiktok.com/upload';
    }
}
