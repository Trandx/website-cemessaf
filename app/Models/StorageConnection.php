<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Connexion à un serveur compatible S3 (RustFS, MinIO, AWS S3…), réutilisable par
 * plusieurs espaces de stockage (ex. public et privé sur le même serveur, avec le même compte).
 * Les clés sont chiffrées en base (APP_KEY) et ne sont jamais sérialisées ni réaffichées.
 */
class StorageConnection extends Model
{
    /** fournisseur => [libellé, endpoint requis, path-style par défaut, clés requises] */
    public const PROVIDERS = [
        'rustfs' => ['RustFS', true, true, true],
        'minio' => ['MinIO', true, true, true],
        'aws' => ['Amazon S3', false, false, false],
        'other' => ['Autre service compatible S3', true, false, true],
    ];

    protected $fillable = ['label', 'provider', 'endpoint', 'use_ssl', 'region', 'use_path_style_endpoint'];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'use_ssl' => 'boolean',
            'use_path_style_endpoint' => 'boolean',
            'last_test_ok' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    public function disks(): HasMany
    {
        return $this->hasMany(StorageDisk::class, 'connection_id');
    }

    public function providerLabel(): string
    {
        return self::PROVIDERS[$this->provider][0] ?? $this->provider;
    }

    public function credential(string $key): ?string
    {
        return $this->credentials[$key] ?? null;
    }

    public function hasCredential(string $key): bool
    {
        return filled($this->credentials[$key] ?? null);
    }

    /** Une valeur vide conserve la valeur enregistrée. */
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

    /** URL complète du point d'accès (schéma selon SSL), ou null (AWS : point d'accès régional). */
    public function endpointUrl(): ?string
    {
        return filled($this->endpoint) ? ($this->use_ssl ? 'https://' : 'http://').$this->endpoint : null;
    }

    /** Partie « connexion » d'une configuration de disque S3 Flysystem. */
    public function toClientConfig(): array
    {
        return array_filter([
            'key' => $this->credential('access_key'),
            'secret' => $this->credential('secret_key'),
            'region' => $this->region ?: 'us-east-1',
            'endpoint' => $this->endpointUrl(),
            'use_path_style_endpoint' => $this->use_path_style_endpoint,
        ], fn ($v) => $v !== null) + ['use_path_style_endpoint' => false];
    }

    /** Secrets à masquer dans tout message (journal, erreur affichée). */
    public function secrets(): array
    {
        return array_values(array_filter([$this->credential('access_key'), $this->credential('secret_key')]));
    }
}
