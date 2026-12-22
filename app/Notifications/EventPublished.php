<?php

namespace App\Notifications;

use App\Models\Post;

class EventPublished extends WebxNotification
{
    public function __construct(public Post $post)
    {
        parent::__construct();
    }

    public function title(): string { return 'Événement publié : '.$this->post->title; }

    public function body(): string
    {
        $count = $this->post->socialPublications()->whereIn('status', ['pending', 'processing'])->count();

        return 'L’événement est en ligne'.($count ? ' ; '.$count.' diffusion(s) sociale(s) en cours.' : '.');
    }

    public function url(): ?string { return route('admin.posts.edit', $this->post); }

    public function icon(): string { return 'megaphone'; }

    public function level(): string { return 'success'; }
}
