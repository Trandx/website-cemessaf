<?php

namespace App\Models;

use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Album de la galerie (catégorie, thème ou événement).
 */
class Album extends Model
{
    use HasFactory, HasPublication, HasSlug;

    protected $fillable = [
        'title', 'slug', 'description', 'site_id', 'event_date', 'status', 'published_at', 'sort_order', 'author_id',
    ];

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('sort_order')->orderBy('id');
    }

    public function cover(): HasOne
    {
        // La photo de couverture est placée en tête (sort_order le plus bas) par PhotoController::cover().
        return $this->hasOne(Photo::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
