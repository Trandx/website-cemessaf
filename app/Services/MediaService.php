<?php

namespace App\Services;

use App\Support\Media;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
 * Documents : stockés sur le disque privé (storage/app/private), hors de la
 * racine web, et servis par un contrôleur qui contrôle l'accès.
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
    public function storeImage(UploadedFile|string $file, string $folder = 'media'): array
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
        $disk = Storage::disk('public');

        foreach (Media::WIDTHS as $targetWidth) {
            $w = min($targetWidth, $width);
            $h = (int) round($height * ($w / $width));
            $canvas = imagecreatetruecolor($w, $h);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $width, $height);

            ob_start();
            imagewebp($canvas, null, 80);
            $disk->put("{$base}-{$targetWidth}.webp", (string) ob_get_clean());
            imagedestroy($canvas);
        }
        imagedestroy($source);

        return ['path' => $base, 'width' => $width, 'height' => $height];
    }

    /**
     * Vidéo téléversée : type réel vérifié, nom aléatoire, stockage public (lecture en streaming).
     *
     * @return array{path: string, mime_type: string, size: int}
     */
    public function storeVideo(UploadedFile $file): array
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $ext = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'][$mime] ?? null;
        if (! $ext) {
            throw new InvalidArgumentException('Format vidéo non autorisé (MP4, WebM ou MOV).');
        }
        $path = $file->storeAs('media/videos/'.now()->format('Y/m'), Str::uuid()->toString().'.'.$ext, 'public');

        return ['path' => $path, 'mime_type' => $mime, 'size' => $file->getSize()];
    }

    public function deletePublicFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public function deleteImage(?string $base): void
    {
        if ($base) {
            Storage::disk('public')->delete(Media::variantPaths($base));
        }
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
        $path = $file->storeAs('documents/'.now()->format('Y/m'), $name, 'local');

        return [
            'path' => $path,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 180, ''),
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ];
    }

    public function deleteDocument(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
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
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
