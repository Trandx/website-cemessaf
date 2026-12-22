<?php

namespace App\Models;

use App\Models\Concerns\HasContactProfiles;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RendersMarkdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Service médical (kind = service) ou activité / réalisation (kind = activity).
 */
class Service extends Model
{
    use HasContactProfiles, HasFactory, HasPublication, HasSlug, RendersMarkdown;

    public const KINDS = [
        'service' => ['label' => 'Services', 'singular' => 'Service', 'route' => 'services'],
        'activity' => ['label' => 'Activités', 'singular' => 'Activité', 'route' => 'activites'],
    ];

    protected $fillable = [
        'kind', 'title', 'slug', 'icon', 'summary', 'body', 'extra_info', 'cover_path', 'status',
        'published_at', 'is_featured', 'sort_order', 'seo_title', 'seo_description', 'author_id',
    ];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean'];
    }

    public function scopeOfKind(Builder $query, string $kind): Builder
    {
        return $query->where('kind', $kind);
    }

    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function publicUrl(): string
    {
        return $this->kind === 'activity'
            ? route('activities.show', $this)
            : route('services.show', $this);
    }
}
