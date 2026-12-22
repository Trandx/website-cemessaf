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

    /**
     * Clé de cache versionnée par les valeurs par défaut : une mise à jour qui ajoute
     * un réglage n'est jamais masquée par un cache construit avant elle.
     */
    private static function key(): string
    {
        static $key;

        return $key ??= self::CACHE_KEY.'.'.substr(md5(json_encode([self::DEFAULTS, SettingsSections::DEFAULTS])), 0, 10);
    }

    /** @return array<string, string|null> */
    public static function all(): array
    {
        return Cache::rememberForever(self::key(), function () {
            $stored = Schema::hasTable('settings')
                ? Setting::query()->pluck('value', 'key')->all()
                : [];

            return array_merge(self::DEFAULTS, SettingsSections::DEFAULTS, array_filter($stored, fn ($v) => $v !== null && $v !== ''));
        });
    }

    /** Valeur enregistrée par un administrateur (sans valeur par défaut), ou null. */
    public static function stored(string $key): ?string
    {
        return Cache::rememberForever(self::CACHE_KEY.'.stored', fn () => Schema::hasTable('settings')
            ? Setting::query()->pluck('value', 'key')->all() : [])[$key] ?? null;
    }

    /** Nombre d'éléments par page dans les listes de l'administration (CMS › Général). */
    public static function perPage(): int
    {
        return max(10, min(100, (int) self::get('admin_per_page', '25')));
    }

    public static function bool(string $key): bool
    {
        return in_array(self::get($key), ['1', 'true', 'on'], true);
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
        Cache::forget(self::key());
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::CACHE_KEY.'.stored');
    }
}
