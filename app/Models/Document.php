<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Number;

/**
 * Document joint (PDF, etc.). Stocké sur le disque privé et servi par
 * DocumentController uniquement si le contenu parent est publié.
 */
class Document extends Model
{
    protected $fillable = ['title', 'path', 'disk', 'original_name', 'mime_type', 'size'];

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }

    public function extension(): string
    {
        return strtoupper(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }
}
