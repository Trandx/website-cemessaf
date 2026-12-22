<?php

namespace App\Models\Concerns;

use App\Models\ContactProfile;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** Profils de contact spécifiques à un contenu (affichés sur sa page, à la place des profils par défaut). */
trait HasContactProfiles
{
    public function contactProfiles(): MorphToMany
    {
        return $this->morphToMany(ContactProfile::class, 'contactable')->where('is_active', true)->orderBy('sort_order');
    }

    public static function bootHasContactProfiles(): void
    {
        static::deleting(fn ($model) => $model->contactProfiles()->detach());
    }
}
