<?php

namespace App\Console\Commands;

use App\Models\MediaFile;
use App\Services\MediaService;
use App\Services\Storage\StorageManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;

/**
 * Indexe dans la médiathèque les fichiers déjà présents sur un disque (images des
 * contenus antérieurs à la médiathèque, fichiers migrés). Parcours paresseux,
 * idempotent : les fichiers déjà indexés sont ignorés.
 */
class SyncMediaLibrary extends Command
{
    protected $signature = 'media:sync {--disk= : Disque à indexer (par défaut : disque des médias)}';

    protected $description = 'Indexe dans la médiathèque les fichiers présents sur le disque des médias';

    public function handle(StorageManager $storage, MediaService $media): int
    {
        $diskName = $this->option('disk') ?: $storage->mediaDisk();
        $disk = Storage::disk($diskName);
        $known = MediaFile::query()->where('disk', $diskName)->pluck('path')->flip();
        $added = 0;
        $images = [];

        foreach ($disk->getDriver()->listContents('', true) as $item) {
            if (! $item instanceof FileAttributes) {
                continue;
            }
            $path = $item->path();
            if (str_starts_with($path, 'branding/') || str_starts_with($path, '.webx-probe/') || str_starts_with(basename($path), '.') || str_ends_with($path, '-social.jpg')) {
                continue;
            }
            if (preg_match('/^(.+)-(480|960|1600)\.webp$/', $path, $m)) {
                $images[$m[1]] = ($images[$m[1]] ?? 0) + (int) $item->fileSize();

                continue;
            }
            if (isset($known[$path])) {
                continue;
            }
            $kind = str_starts_with((string) $item->mimeType(), 'video/') || preg_match('/\.(mp4|webm|mov)$/i', $path) ? 'video' : 'file';
            $media->index($diskName, $path, $kind, ['original_name' => basename($path), 'size' => (int) $item->fileSize(), 'mime_type' => rescue(fn () => $disk->mimeType($path), null, false), 'uploaded_by' => null]);
            $added++;
        }

        foreach ($images as $base => $size) {
            if (isset($known[$base])) {
                continue;
            }
            $dims = rescue(fn () => getimagesizefromstring($disk->get("{$base}-480.webp")), null, false);
            $ratio = $dims ? $dims[1] / max(1, $dims[0]) : null;
            $media->index($diskName, $base, 'image', [
                'name' => basename($base), 'original_name' => basename($base).'.webp', 'mime_type' => 'image/webp', 'size' => $size,
                'width' => $dims ? 1600 : null, 'height' => $ratio ? (int) round(1600 * $ratio) : null, 'uploaded_by' => null,
            ]);
            $added++;
        }

        $this->info("{$added} fichier(s) ajouté(s) à la médiathèque (disque : {$storage->label($diskName)}).");

        return self::SUCCESS;
    }
}
