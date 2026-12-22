<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Accès en lecture/écriture aux paramètres du site, avec mise en cache.
 */
final class Settings
{
    private const CACHE_KEY = 'site.settings';

    /** Valeurs par défaut (issues des informations publiques du CEMESSAF). */
    public const DEFAULTS = [
        'site_name' => 'CEMESSAF',
        'site_full_name' => 'Centre Médical Spécialisé Sans Frontières',
        'tagline' => "Notre souci, c'est votre santé",
        'appointment_note' => 'La prise de rendez-vous est gratuite.',
        'youtube_channel_url' => null,
        'facebook_url' => null,
        'default_seo_description' => 'CEMESSAF, Centre Médical Spécialisé Sans Frontières : ophtalmologie et soins bucco-dentaires à Yaoundé (Mvog-Ada) et à Douala (Bonamoussadi). Prise de rendez-vous gratuite.',
    ];

    /** @return array<string, string|null> */
    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $stored = Schema::hasTable('settings')
                ? Setting::query()->pluck('value', 'key')->all()
                : [];

            return array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null && $v !== ''));
        });
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all()[$key] ?? $default;
    }

    /** @param array<string, string|null> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        self::flush();
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
