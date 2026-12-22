<?php

namespace App\Services\Social\Data;

use App\Models\Post;
use App\Support\Media;
use Carbon\CarbonInterface;

/** Contenu à diffuser, indépendant de la plateforme. */
final class SocialPayload
{
    public function __construct(
        public string $title,
        public string $summary,
        public string $url,
        public ?CarbonInterface $startsAt = null,
        public ?CarbonInterface $endsAt = null,
        public ?string $location = null,
        public ?string $customText = null,
        public ?string $imageUrl = null,      // JPEG public (Instagram, Facebook, Telegram)
        public ?string $videoPath = null,     // chemin sur le disque des médias (YouTube)
        public ?string $videoMime = null,
    ) {}

    public static function fromPost(Post $post, ?string $customText = null): self
    {
        $video = $post->videos()->where('kind', 'video')->first();
        $image = $post->primaryImagePath();

        return new self(
            title: $post->title,
            summary: (string) ($post->excerpt ?: \App\Support\Markdown::excerpt($post->body, 400)),
            url: $post->publicUrl(),
            startsAt: $post->event_starts_at,
            endsAt: $post->event_ends_at,
            location: $post->event_location,
            customText: filled($customText) ? $customText : null,
            imageUrl: $image ? Media::socialJpegUrl($image) : null,
            videoPath: $video?->storagePath(),
            videoMime: $video?->mime_type,
        );
    }

    /** Date lisible : « samedi 12 décembre 2026 à 9 h 00 ». */
    public function dateLine(): ?string
    {
        if (! $this->startsAt) {
            return null;
        }
        $line = $this->startsAt->translatedFormat('l j F Y \à G \h i');
        if ($this->endsAt && ! $this->endsAt->isSameDay($this->startsAt)) {
            $line .= ' au '.$this->endsAt->translatedFormat('l j F Y');
        }

        return $line;
    }
}
