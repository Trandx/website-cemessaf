<?php

namespace App\Notifications;

use App\Models\SocialPublication;

class SocialPublicationSucceeded extends WebxNotification
{
    public function __construct(public SocialPublication $publication)
    {
        parent::__construct();
    }

    public function title(): string { return 'Diffusion réussie sur '.$this->publication->integration_name; }

    public function body(): string { return '« '.$this->publication->post->title.' » a été publié sur '.$this->publication->integration_name.'.'; }

    public function url(): ?string { return route('admin.social.history', ['evenement' => $this->publication->post_id]); }

    public function icon(): string { return 'circle-check'; }

    public function level(): string { return 'success'; }
}
