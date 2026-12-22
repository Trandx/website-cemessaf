<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Profil de contact (Secrétariat, Direction, Centre de Douala…) : un numéro
 * principal et plusieurs canaux (téléphone, WhatsApp, Telegram…).
 */
class ContactProfile extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'country_code', 'phone', 'site_id', 'is_active', 'show_in_widget', 'use_for_appointments', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'show_in_widget' => 'boolean', 'use_for_appointments' => 'boolean'];
    }

    public function channels(): HasMany
    {
        return $this->hasMany(ContactChannel::class)->chaperone('profile')->orderBy('sort_order')->orderBy('id');
    }

    public function activeChannels(): HasMany
    {
        return $this->channels()->where('is_active', true);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /** Numéro international complet, chiffres uniquement (ex. 237679313061). */
    public function internationalDigits(): ?string
    {
        if (blank($this->phone)) {
            return null;
        }
        $phone = preg_replace('/[^\d+]/', '', $this->phone);
        if (str_starts_with($phone, '+')) {
            return ltrim($phone, '+');
        }
        $code = preg_replace('/\D/', '', $this->country_code ?: '');
        $phone = ltrim($phone, '0');

        return str_starts_with($phone, $code) ? $phone : $code.$phone;
    }

    /** Numéro lisible : +237 679 31 30 61. */
    public function displayPhone(): ?string
    {
        $digits = $this->internationalDigits();
        if (! $digits) {
            return null;
        }
        $code = preg_replace('/\D/', '', $this->country_code ?: '');
        $local = str_starts_with($digits, $code) ? substr($digits, strlen($code)) : $digits;

        return '+'.$code.' '.trim(preg_replace('/^(\d{3})(\d{2})(\d{2})(\d{2})$/', '$1 $2 $3 $4', $local) ?: $local);
    }

    public function channel(string $type): ?ContactChannel
    {
        return $this->activeChannels->firstWhere('type', $type);
    }
}
