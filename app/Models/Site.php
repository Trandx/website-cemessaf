<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RendersMarkdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Implantation du CEMESSAF (ex. Yaoundé – Mvog-Ada, Douala – Bonamoussadi).
 */
class Site extends Model
{
    use HasFactory, HasSlug, RendersMarkdown;

    protected string $slugFrom = 'name';

    protected $fillable = [
        'name', 'slug', 'city', 'neighborhood', 'address', 'address_details', 'summary', 'description',
        'phones', 'emails', 'opening_hours', 'specialties', 'latitude', 'longitude', 'plus_code',
        'image_path', 'is_active', 'sort_order', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'phones' => 'array',
            'emails' => 'array',
            'opening_hours' => 'array',
            'specialties' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function albums(): HasMany
    {
        return $this->hasMany(Album::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Numéro au format international sans espaces, pour les liens tel: et WhatsApp. */
    public static function dialable(string $phone): string
    {
        return preg_replace('/[^0-9+]/', '', $phone);
    }

    public function primaryPhone(): ?string
    {
        return $this->phones[0] ?? null;
    }

    public function mapUrl(): ?string
    {
        if (! $this->hasCoordinates()) {
            return null;
        }

        return sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=18/%1$s/%2$s', $this->latitude, $this->longitude);
    }

    public function mapEmbedUrl(): ?string
    {
        if (! $this->hasCoordinates()) {
            return null;
        }
        $d = 0.004;

        return sprintf(
            'https://www.openstreetmap.org/export/embed.html?bbox=%s,%s,%s,%s&layer=mapnik&marker=%s,%s',
            $this->longitude - $d, $this->latitude - $d, $this->longitude + $d, $this->latitude + $d,
            $this->latitude, $this->longitude
        );
    }
}
