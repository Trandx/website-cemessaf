<?php

namespace App\Models;

use App\Models\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Élément de carrousel administrable.
 */
class Slide extends Model
{
    use HasFactory, HasPublication;

    public const PLACEMENTS = [
        'home' => "Carrousel principal (page d'accueil)",
        'about' => 'Carrousel « Le CEMESSAF »',
    ];

    protected $fillable = [
        'placement', 'title', 'subtitle', 'image_path', 'image_alt', 'cta_label', 'cta_url',
        'starts_at', 'ends_at', 'status', 'published_at', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /** Éléments publiés, dans leur fenêtre de diffusion, pour un emplacement donné. */
    public function scopeLive(Builder $query, string $placement): Builder
    {
        return $query->published()
            ->where('placement', $placement)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
