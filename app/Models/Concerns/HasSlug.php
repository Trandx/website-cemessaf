<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Génère automatiquement un identifiant d'URL (slug) unique à partir du titre.
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::saving(function ($model) {
            $source = $model->slug ?: $model->{$model->slugSource()};
            $base = Str::slug((string) $source) ?: Str::lower(Str::random(8));
            $base = Str::limit($base, 180, '');

            $slug = $base;
            $i = 2;
            while (static::query()
                ->where('slug', $slug)
                ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))
                ->exists()) {
                $slug = $base.'-'.$i++;
            }
            $model->slug = $slug;
        });
    }

    protected function slugSource(): string
    {
        return property_exists($this, 'slugFrom') ? $this->slugFrom : 'title';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
