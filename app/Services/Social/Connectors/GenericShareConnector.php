<?php

namespace App\Services\Social\Connectors;

use App\Models\SocialIntegration;
use App\Services\Social\Data\SocialPayload;

/**
 * Autre plateforme : modèle d'URL de partage configurable, par exemple
 * https://www.threads.net/intent/post?text={text} ou https://bsky.app/intent/compose?text={text}.
 */
class GenericShareConnector extends ShareConnector
{
    public function platform(): string { return 'other'; }

    public function label(): string { return 'Autre plateforme (partage assisté)'; }

    public function icon(): string { return 'share-2'; }

    public function capabilities(): string
    {
        return 'Génère un lien de partage à partir d’un modèle d’URL ({text} et {url} sont remplacés).';
    }

    public function accountField(): array
    {
        return ['label' => 'Compte ou page', 'hint' => 'Facultatif.', 'required' => false];
    }

    public function settingFields(): array
    {
        return ['share_url' => ['label' => 'Modèle d’URL de partage', 'type' => 'text', 'hint' => 'Ex. https://www.threads.net/intent/post?text={text}', 'default' => '']];
    }

    protected function shareUrl(SocialIntegration $i, SocialPayload $p): string
    {
        $template = (string) $i->setting('share_url');
        if (! str_starts_with($template, 'https://')) {
            return $p->url;
        }

        return strtr($template, ['{text}' => rawurlencode($this->text($p)), '{url}' => rawurlencode($p->url)]);
    }
}
