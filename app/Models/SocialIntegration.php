<?php

namespace App\Models;

use App\Services\Social\Contracts\SocialConnector;
use App\Services\Social\ConnectorRegistry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Compte de réseau social connecté.
 *
 * Sécurité des identifiants :
 *  - colonne `credentials` chiffrée (cast encrypted:array, AES-256 + MAC, clé APP_KEY) ;
 *  - jamais sérialisée (attribut caché) ni affichée : les formulaires indiquent
 *    seulement si une valeur est configurée ;
 *  - lisible uniquement côté serveur via credential().
 */
class SocialIntegration extends Model
{
    use HasFactory;

    public const STATUSES = [
        'unknown' => ['Non testée', ''],
        'connected' => ['Connectée', 'badge-success'],
        'error' => ['Erreur', 'badge-danger'],
        'expired' => ['Jeton expiré', 'badge-warning'],
    ];

    protected $fillable = ['platform', 'name', 'account_id', 'account_name', 'settings', 'is_active', 'created_by'];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'settings' => 'array',
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
            'token_expires_at' => 'datetime',
            'last_refreshed_at' => 'datetime',
            'expiry_notified_at' => 'datetime',
        ];
    }

    public function publications(): HasMany
    {
        return $this->hasMany(SocialPublication::class);
    }

    public function connector(): SocialConnector
    {
        return app(ConnectorRegistry::class)->for($this->platform);
    }

    public function credential(string $key): ?string
    {
        $value = $this->credentials[$key] ?? null;

        return $value === '' ? null : $value;
    }

    public function hasCredential(string $key): bool
    {
        return filled($this->credentials[$key] ?? null);
    }

    /** Fusionne de nouveaux secrets : un champ laissé vide conserve la valeur existante. */
    public function mergeCredentials(array $values): void
    {
        $current = $this->credentials ?? [];
        foreach ($values as $key => $value) {
            if (filled($value)) {
                $current[$key] = trim((string) $value);
            }
        }
        $this->credentials = $current;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->settings[$key] ?? $default;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return self::STATUSES[$this->status][1] ?? '';
    }

    public function tokenExpiresSoon(): bool
    {
        return $this->token_expires_at !== null && $this->token_expires_at->lte(now()->addDays(config('social.expiry_warning_days')));
    }

    /** Valeurs secrètes, pour les masquer dans tout message d'erreur ou journal. @return list<string> */
    public function secretValues(): array
    {
        return array_values(array_filter(array_map('strval', $this->credentials ?? []), fn ($v) => strlen($v) >= 6));
    }
}
