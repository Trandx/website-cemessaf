<?php

namespace App\Services;

use App\Support\Media;
use GdImage;
use Illuminate\Http\UploadedFile;
use App\Models\MediaFile;
use App\Services\Storage\StorageManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Traitement sécurisé des fichiers téléversés.
 *
 * Images : le type réel est vérifié (signature binaire), puis l'image est
 * entièrement ré-encodée en WebP à plusieurs largeurs. Le ré-encodage
 * supprime métadonnées EXIF (dont la géolocalisation) et toute charge utile
 * cachée ; aucun fichier d'origine n'est conservé. Les noms sont aléatoires.
 *
 * Documents : stockés sur le disque des documents (privé : storage/app/private ou
 * bucket privé), hors de la racine web, et servis par un contrôleur qui contrôle l'accès.
 *
 * Les disques sont ceux choisis dans CMS › Stockage (local ou compatible S3 : RustFS…).
 * Chaque fichier est indexé dans la médiathèque pour pouvoir être réutilisé. Un fichier
 * n'est supprimé physiquement que s'il n'est plus référencé par aucun contenu.
 */
class MediaService
{
    private const IMAGE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public const DOCUMENT_MIMES = [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.oasis.opendocument.text' => 'odt',
    ];

    /**
     * @return array{path: string, width: int, height: int}
     */
    public function __construct(private StorageManager $storage, private MediaUsage $usage) {}

    public function storeImage(UploadedFile|string $file, string $folder = 'media', array $index = []): array
    {
        $realPath = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $info = @getimagesize($realPath);
        if ($info === false || ! in_array($info[2], self::IMAGE_TYPES, true)) {
            throw new InvalidArgumentException("Le fichier n'est pas une image JPEG, PNG ou WebP valide.");
        }
        [$width, $height, $type] = $info;
        if ($width * $height > 50_000_000) {
            throw new InvalidArgumentException("L'image est trop grande (50 mégapixels maximum).");
        }

        @ini_set('memory_limit', '512M');
        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
        };
        if (! $source instanceof GdImage) {
            throw new InvalidArgumentException("L'image n'a pas pu être lue.");
        }

        if ($type === IMAGETYPE_JPEG) {
            $source = $this->applyExifOrientation($source, $realPath);
            $width = imagesx($source);
            $height = imagesy($source);
        }

        $base = trim($folder, '/').'/'.now()->format('Y/m').'/'.Str::uuid()->toString();
        $diskName = $this->storage->mediaDisk();
        $disk = $this->storage->media();
        $size = 0;

        foreach (Media::WIDTHS as $targetWidth) {
            $w = min($targetWidth, $width);
            $h = (int) round($height * ($w / $width));
            $canvas = imagecreatetruecolor($w, $h);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $width, $height);

            ob_start();
            imagewebp($canvas, null, max(60, min(95, (int) \App\Support\Settings::get('media_webp_quality', '80'))));
            $bytes = (string) ob_get_clean();
            $disk->put("{$base}-{$targetWidth}.webp", $bytes);
            $size += strlen($bytes);
            unset($canvas); // libère l’image (imagedestroy() est obsolète depuis PHP 8.5)
        }
        unset($source); // libère l’image (imagedestroy() est obsolète depuis PHP 8.5)

        $this->index($diskName, $base, 'image', [
            'original_name' => $file instanceof UploadedFile ? $file->getClientOriginalName() : basename($file),
            'mime_type' => 'image/webp', 'size' => $size, 'width' => $width, 'height' => $height,
            'checksum' => hash_file('sha256', $realPath),
        ] + $index);

        return ['path' => $base, 'width' => $width, 'height' => $height, 'disk' => $diskName];
    }

    /**
     * Vidéo téléversée : type réel vérifié, nom aléatoire, stockage public (lecture en streaming).
     *
     * @return array{path: string, mime_type: string, size: int}
     */
    public function storeVideo(UploadedFile $file, array $index = []): array
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $ext = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'][$mime] ?? null;
        if (! $ext) {
            throw new InvalidArgumentException('Format vidéo non autorisé (MP4, WebM ou MOV).');
        }
        $diskName = $this->storage->mediaDisk();
        $path = $file->storeAs('media/videos/'.now()->format('Y/m'), Str::uuid()->toString().'.'.$ext, $diskName);
        $this->index($diskName, $path, 'video', ['original_name' => $file->getClientOriginalName(), 'mime_type' => $mime, 'size' => $file->getSize(), 'checksum' => hash_file('sha256', $file->getRealPath())] + $index);

        return ['path' => $path, 'mime_type' => $mime, 'size' => $file->getSize()];
    }

    /**
     * Fichier quelconque (médiathèque) : type réel vérifié contre la liste autorisée.
     */
    public function storeFile(UploadedFile $file, array $index = []): MediaFile
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $allowed = config('media.file_mimes');
        if (! isset($allowed[$mime])) {
            throw new InvalidArgumentException('Type de fichier non autorisé dans la médiathèque.');
        }
        $diskName = $this->storage->mediaDisk();
        $path = $file->storeAs('media/files/'.now()->format('Y/m'), Str::uuid()->toString().'.'.$allowed[$mime], $diskName);

        return $this->index($diskName, $path, 'file', ['original_name' => $file->getClientOriginalName(), 'mime_type' => $mime, 'size' => $file->getSize(), 'checksum' => hash_file('sha256', $file->getRealPath())] + $index);
    }

    /**
     * Libère un fichier public. Il n'est supprimé que s'il n'est plus utilisé ailleurs
     * (un même média peut servir à plusieurs contenus via la médiathèque).
     * $owner : enregistrement qui abandonne cette référence (encore présent en base).
     */
    public function deletePublicFile(?string $path, ?Model $owner = null): void
    {
        if ($path && ! $this->stillUsed($path, $owner)) {
            $this->storage->media()->delete($path);
            MediaFile::query()->where('disk', $this->storage->mediaDisk())->where('path', $path)->delete();
        }
    }

    public function deleteImage(?string $base, ?Model $owner = null): void
    {
        if ($base && ! $this->stillUsed($base, $owner)) {
            $this->storage->media()->delete(Media::variantPaths($base));
            MediaFile::query()->where('disk', $this->storage->mediaDisk())->where('path', $base)->delete();
        }
    }

    private function stillUsed(string $path, ?Model $owner): bool
    {
        $refs = $this->usage->references($path, $owner);
        if ($refs) {
            Log::info('Média conservé : encore utilisé', ['path' => $path, 'references' => count($refs)]);
        }

        return $refs !== [];
    }

    /** Indexe un fichier dans la médiathèque (idempotent). */
    public function index(string $disk, string $path, string $kind, array $meta = []): MediaFile
    {
        $name = $meta['name'] ?? pathinfo((string) ($meta['original_name'] ?? basename($path)), PATHINFO_FILENAME);

        return MediaFile::query()->updateOrCreate(['disk' => $disk, 'path' => $path], array_filter([
            'kind' => $kind,
            'name' => Str::limit($name ?: basename($path), 180, ''),
            'original_name' => isset($meta['original_name']) ? Str::limit(basename($meta['original_name']), 180, '') : null,
            'mime_type' => $meta['mime_type'] ?? null,
            'size' => $meta['size'] ?? 0,
            'width' => $meta['width'] ?? null,
            'height' => $meta['height'] ?? null,
            'checksum' => $meta['checksum'] ?? null,
            'folder_id' => $meta['folder_id'] ?? null,
            'alt' => $meta['alt'] ?? null,
            'uploaded_by' => $meta['uploaded_by'] ?? auth()->id(),
        ], fn ($v) => $v !== null));
    }

    /**
     * @return array{path: string, original_name: string, mime_type: string, size: int}
     */
    public function storeDocument(UploadedFile $file): array
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()); // type réel, lu dans le contenu
        if (! isset(self::DOCUMENT_MIMES[$mime])) {
            throw new InvalidArgumentException('Format de document non autorisé.');
        }
        $name = Str::uuid()->toString().'.'.self::DOCUMENT_MIMES[$mime];
        $path = $file->storeAs('documents/'.now()->format('Y/m'), $name, $this->storage->documentsDisk());

        return [
            'path' => $path,
            'disk' => $this->storage->documentsDisk(),
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 180, ''),
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ];
    }

    public function deleteDocument(?string $path, ?string $disk = null): void
    {
        if ($path) {
            \Illuminate\Support\Facades\Storage::disk($disk ?: $this->storage->documentsDisk())->delete($path);
        }
    }

    private function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $rotated = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };
        if ($rotated instanceof GdImage) {
            unset($image); // libère l’image (imagedestroy() est obsolète depuis PHP 8.5)

            return $rotated;
        }

        return $image;
    }
}
