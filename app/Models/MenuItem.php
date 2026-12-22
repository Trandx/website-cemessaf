<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    public const TYPES = [
        'route' => 'Page du site',
        'page' => 'Page de contenu',
        'url' => 'Adresse personnalisée',
        'auto_pages' => 'Pages institutionnelles (liste automatique)',
    ];

    protected $fillable = ['location', 'parent_id', 'label', 'type', 'route', 'page_id', 'url', 'icon', 'new_tab', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return ['new_tab' => 'boolean', 'is_visible' => 'boolean', 'sort_order' => 'integer'];
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
