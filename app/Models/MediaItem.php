<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * Média rattaché à un contenu : image de galerie, vidéo téléversée ou vidéo YouTube.
 */
class MediaItem extends Model
{
    protected $fillable = ['collection', 'kind', 'path', 'youtube_id', 'mime_type', 'size', 'width', 'height', 'caption', 'alt', 'sort_order'];

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isImage(): bool
    {
        return $this->kind === 'image';
    }

    public function isVideoFile(): bool
    {
        return $this->kind === 'video';
    }

    public function isYoutube(): bool
    {
        return $this->kind === 'youtube';
    }

    public function url(string $size = 'lg'): ?string
    {
        return match ($this->kind) {
            'image' => Media::url($this->path, $size),
            'video' => $this->path ? Storage::disk('public')->url($this->path) : null,
            'youtube' => 'https://www.youtube.com/watch?v='.$this->youtube_id,
            default => null,
        };
    }

    public function absolutePath(): ?string
    {
        return $this->path ? Storage::disk('public')->path($this->path) : null;
    }

    public function altText(): string
    {
        return $this->alt ?: ($this->caption ?: '');
    }
}
