<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Espace de stockage S3 : un emplacement (bucket + préfixe) sur une connexion, avec un mode
 * d'accès. « public » : fichiers diffusés par URL publique ou CDN ; « signed » (privé) :
 * aucun accès direct, URL temporaires signées délivrées par l'application après autorisation.
 *
 * Aucune ACL n'est jamais envoyée : l'exposition publique se règle côté bucket ou CDN,
 * séparément des permissions IAM du compte (docs/STOCKAGE.md).
 */
class StorageDisk extends Model
{
    public const RESERVED = ['local', 'public', 's3', 'rustfs', 'rustfs-private'];

    protected $fillable = ['name', 'label', 'driver', 'connection_id', 'bucket', 'root', 'public_url', 'cdn_url', 'url_mode', 'signed_ttl', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_test_ok' => 'boolean',
            'last_tested_at' => 'datetime',
            'signed_ttl' => 'integer',
        ];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(StorageConnection::class, 'connection_id');
    }

    public function isPrivate(): bool
    {
        return $this->url_mode === 'signed';
    }

    public function prefix(): string
    {
        return trim((string) $this->root, '/');
    }

    /** Même emplacement physique (connexion, bucket, préfixe) ? */
    public function sameLocation(int $connectionId, string $bucket, ?string $prefix): bool
    {
        return $this->connection_id === $connectionId && $this->bucket === $bucket && $this->prefix() === trim((string) $prefix, '/');
    }

    /** Configuration du disque Laravel (driver s3 de Flysystem). */
    public function toDiskConfig(): array
    {
        return self::s3Config($this->server?->toClientConfig() ?? [], $this->bucket, $this->prefix(), [
            'url' => $this->isPrivate() ? null : ($this->cdn_url ?: $this->public_url),
            'label' => $this->label, 'url_mode' => $this->url_mode, 'signed_ttl' => $this->signed_ttl,
            'public_url' => $this->public_url, 'cdn_url' => $this->cdn_url, 'managed' => true,
        ]);
    }

    /**
     * Configuration Flysystem commune (disques gérés, .env et tests de connexion).
     * Pas d'option « visibility » : aucune ACL n'est envoyée (s3:PutObjectAcl non requis,
     * compatible avec les buckets « ACL désactivées ») ; retain_visibility désactivé pour
     * ne jamais lire les ACL (s3:GetObjectAcl non requis).
     */
    public static function s3Config(array $client, string $bucket, ?string $prefix, array $webx): array
    {
        return $client + [
            'driver' => 's3',
            'bucket' => $bucket,
            'root' => trim((string) $prefix, '/') ?: null,
            'url' => isset($webx['url']) && $webx['url'] ? rtrim($webx['url'], '/') : null,
            'retain_visibility' => false,
            'throw' => true,
            'report' => false,
            'http' => ['connect_timeout' => 5, 'timeout' => 120],
            'webx' => $webx,
        ];
    }
}
