<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Diffusion d'un événement sur une plateforme : statut indépendant et historique. */
class SocialPublication extends Model
{
    public const STATUSES = [
        'pending' => ['En attente', '', 'circle-dashed'],
        'processing' => ['En cours de traitement', 'badge-info', 'loader-circle'],
        'published' => ['Publiée', 'badge-success', 'circle-check'],
        'failed' => ['Échec', 'badge-danger', 'circle-x'],
        'cancelled' => ['Annulée', '', 'ban'],
    ];

    protected $fillable = [
        'post_id', 'social_integration_id', 'platform', 'integration_name', 'status', 'message', 'attempts',
        'dispatched_at', 'last_attempt_at', 'published_at', 'external_id', 'external_url', 'error', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'published_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function integration(): BelongsTo
    {
        return $this->belongsTo(SocialIntegration::class, 'social_integration_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SocialPublicationLog::class)->latest('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return self::STATUSES[$this->status][1] ?? '';
    }

    public function statusIcon(): string
    {
        return self::STATUSES[$this->status][2] ?? 'circle';
    }

    public function canRetry(): bool
    {
        return in_array($this->status, ['failed', 'cancelled'], true) && $this->integration?->is_active;
    }

    public function canCancel(): bool
    {
        return $this->status === 'pending';
    }

    public function needsManualShare(): bool
    {
        return $this->status === 'pending' && ($this->meta['manual'] ?? false);
    }
}
