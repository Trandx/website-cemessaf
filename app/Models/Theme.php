<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Version du thème du site public. Une seule version « published » à la fois ;
 * un brouillon « draft » pour la prévisualisation ; les anciennes versions
 * publiées sont « archived » et peuvent être restaurées.
 */
class Theme extends Model
{
    protected $fillable = ['status', 'tokens', 'logos', 'label', 'created_by', 'published_at'];

    protected function casts(): array
    {
        return ['tokens' => 'array', 'logos' => 'array', 'published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
