<?php

namespace App\Models\Concerns;

use App\Models\MediaItem;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Galerie d'images et vidéos (téléversées ou YouTube) rattachées à un contenu. */
trait HasMediaItems
{
    public function mediaItems(): MorphMany
    {
        return $this->morphMany(MediaItem::class, 'mediable')->orderBy('sort_order')->orderBy('id');
    }

    public function gallery(): MorphMany
    {
        return $this->mediaItems()->where('collection', 'gallery');
    }

    public function videos(): MorphMany
    {
        return $this->mediaItems()->where('collection', 'videos');
    }
}
