<?php

namespace App\Models;

use App\Support\HomeLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HomeSection extends Model
{
    protected $fillable = ['type', 'title', 'lead', 'body', 'settings', 'is_visible', 'sort_order'];

    protected $attributes = ['is_visible' => true, 'sort_order' => 0];

    protected function casts(): array
    {
        return ['settings' => 'array', 'is_visible' => 'boolean', 'sort_order' => 'integer'];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    public function label(): string
    {
        return HomeLayout::label($this->type);
    }

    public function icon(): string
    {
        return HomeLayout::TYPES[$this->type]['icon'] ?? 'square';
    }

    /** Titre affiché : personnalisé, sinon titre par défaut du type. */
    public function displayTitle(): ?string
    {
        return filled($this->title) ? $this->title : (HomeLayout::TYPES[$this->type]['title'] ?? null);
    }

    public function displayLead(): ?string
    {
        return filled($this->lead) ? $this->lead : (HomeLayout::DEFAULT_LEADS[$this->type] ?? null);
    }

    /** Nombre d'éléments affichés, borné par le catalogue. */
    public function limit(): ?int
    {
        $limits = HomeLayout::limits($this->type);
        if (! $limits) {
            return null;
        }
        [$default, $min, $max] = $limits;

        return max($min, min($max, (int) ($this->settings['limit'] ?? $default)));
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->settings[$key] ?? $default;
    }

    public function isRepeatable(): bool
    {
        return HomeLayout::isRepeatable($this->type);
    }

    /** Identifiant d'ancre stable pour les titres (aria-labelledby). */
    public function anchor(): string
    {
        return 'accueil-'.$this->type.($this->isRepeatable() ? '-'.$this->id : '');
    }
}
