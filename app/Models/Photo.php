<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo extends Model
{
    use HasFactory;

    protected $fillable = ['album_id', 'path', 'width', 'height', 'caption', 'alt', 'is_cover', 'sort_order'];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function altText(): string
    {
        return $this->alt ?: ($this->caption ?: ($this->relationLoaded('album') ? $this->album?->title : null) ?? 'Photographie CEMESSAF');
    }
}
