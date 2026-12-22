<?php

namespace App\Models;

use App\Services\Storage\StorageManager;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fichier indexé dans la médiathèque. Pour une image, `path` est le chemin de base
 * des variantes WebP (comme dans les contenus) : le même fichier peut être réutilisé
 * par plusieurs contenus sans copie.
 */
class MediaFile extends Model
{
    protected $fillable = ['disk', 'path', 'kind', 'folder_id', 'name', 'original_name', 'mime_type', 'size', 'width', 'height', 'checksum', 'alt', 'uploaded_by'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (filled($term)) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $query->where(fn ($q) => $q->whereLike('name', $like)->orWhereLike('original_name', $like)->orWhereLike('alt', $like));
        }
    }

    public function isImage(): bool
    {
        return $this->kind === 'image';
    }

    /** URL de consultation (publique ou signée selon la configuration du disque). */
    public function url(string $size = 'md'): ?string
    {
        if ($this->kind === 'document') {
            return null; // documents : servis par un contrôleur avec contrôle d'accès
        }

        return $this->isImage()
            ? Media::url($this->path, $size, $this->disk)
            : app(StorageManager::class)->url($this->disk, $this->path);
    }

    /** Emplacement lisible : disque et chemin. */
    public function location(): string
    {
        return app(StorageManager::class)->label($this->disk).' : '.$this->path.($this->isImage() ? '-{largeur}.webp' : '');
    }
}
