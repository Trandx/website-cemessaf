<?php

namespace App\Models;

use App\Models\Concerns\HasMediaItems;
use App\Models\Concerns\HasContactProfiles;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RendersMarkdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Actualité (type = news) ou événement (type = event).
 */
class Post extends Model
{
    use HasContactProfiles, HasFactory, HasMediaItems, HasPublication, HasSlug, RendersMarkdown;

    public const TYPES = [
        'news' => ['label' => 'Actualités', 'singular' => 'Actualité', 'route' => 'news'],
        'event' => ['label' => 'Événements', 'singular' => 'Événement', 'route' => 'events'],
    ];

    protected $fillable = [
        'type', 'title', 'slug', 'excerpt', 'body', 'cover_path', 'cover_alt', 'category_id', 'site_id',
        'status', 'published_at', 'event_starts_at', 'event_ends_at', 'event_location', 'event_participation', 'event_registration_url', 'is_featured',
        'seo_title', 'seo_description', 'author_id',
    ];

    protected function casts(): array
    {
        return [
            'event_starts_at' => 'datetime',
            'event_ends_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function scopeNews(Builder $query): Builder
    {
        return $query->where('type', 'news');
    }

    public function scopeEvents(Builder $query): Builder
    {
        return $query->where('type', 'event');
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->events()->where(function (Builder $q) {
            $q->where('event_ends_at', '>=', now())
                ->orWhere(fn (Builder $q) => $q->whereNull('event_ends_at')->where('event_starts_at', '>=', now()->startOfDay()));
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function isEvent(): bool
    {
        return $this->type === 'event';
    }

    public function publicUrl(): string
    {
        return $this->isEvent() ? route('events.show', $this) : route('news.show', $this);
    }

    /** Diffusions sur les réseaux sociaux de cet événement. */
    public function socialPublications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SocialPublication::class);
    }

    /** Image principale absolue (pour les réseaux sociaux), sinon première image de la galerie. */
    public function primaryImagePath(): ?string
    {
        return $this->cover_path ?: $this->gallery()->value('path');
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 200));
    }
}
