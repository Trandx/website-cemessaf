<?php

namespace App\Notifications;

use App\Models\SocialPublication;

class SocialPublicationFailed extends WebxNotification
{
    public function __construct(public SocialPublication $publication)
    {
        parent::__construct();
    }

    public function title(): string { return 'Échec de diffusion sur '.$this->publication->integration_name; }

    public function body(): string
    {
        return '« '.$this->publication->post->title.' » : '.($this->publication->fresh()->error ?? 'erreur inconnue').' Vous pouvez relancer la diffusion depuis l’historique.';
    }

    public function url(): ?string { return route('admin.social.history', ['statut' => 'failed']); }

    public function icon(): string { return 'circle-x'; }

    public function level(): string { return 'danger'; }
}
