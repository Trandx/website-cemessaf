<?php

namespace App\Models;

use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vidéo de la chaîne YouTube du CEMESSAF, intégrée via youtube-nocookie.com.
 */
class Video extends Model
{
    use HasFactory, HasPublication, HasSlug;

    protected $fillable = [
        'title', 'slug', 'youtube_id', 'description', 'site_id', 'recorded_at', 'poster_path',
        'is_featured', 'status', 'published_at', 'sort_order', 'author_id',
    ];

    protected function casts(): array
    {
        return ['recorded_at' => 'date', 'is_featured' => 'boolean'];
    }

    /** Seules les vidéos publiées disposant d'un identifiant YouTube sont visibles. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->published()->whereNotNull('youtube_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function embedUrl(bool $autoplay = true): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$this->youtube_id.'?rel=0&modestbranding=1'.($autoplay ? '&autoplay=1' : '');
    }

    public function watchUrl(): string
    {
        return 'https://www.youtube.com/watch?v='.$this->youtube_id;
    }

    public function thumbnailUrl(string $quality = 'hqdefault'): string
    {
        return 'https://i.ytimg.com/vi/'.$this->youtube_id.'/'.$quality.'.jpg';
    }

    public function displayDate(): ?\Carbon\CarbonInterface
    {
        return $this->recorded_at ?? $this->published_at;
    }
}
