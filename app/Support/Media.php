<?php

namespace App\Support;

use App\Services\Storage\StorageManager;
use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Résolution des URL des images optimisées.
 *
 * Chaque image téléversée est ré-encodée en plusieurs largeurs WebP par
 * App\Services\MediaService. En base, on stocke uniquement le « chemin de base »
 * (ex. media/2026/12/9f1c…); les variantes sont {base}-{largeur}.webp.
 */
final class Media
{
    public const WIDTHS = ['sm' => 480, 'md' => 960, 'lg' => 1600];

    /** Disque des médias publics (choisi dans CMS › Stockage). */
    public static function disk(): Filesystem
    {
        return app(StorageManager::class)->media();
    }

    public static function diskName(): string
    {
        return app(StorageManager::class)->mediaDisk();
    }

    /** URL d'un fichier du disque des médias (publique ou signée). */
    public static function fileUrl(?string $path, ?string $disk = null): ?string
    {
        return $path ? app(StorageManager::class)->url($disk ?? self::diskName(), $path) : null;
    }

    public static function url(?string $base, string $size = 'md', ?string $disk = null): ?string
    {
        if (! $base) {
            return null;
        }
        $width = self::WIDTHS[$size] ?? self::WIDTHS['md'];

        return self::fileUrl("{$base}-{$width}.webp", $disk);
    }

    public static function srcset(?string $base): ?string
    {
        if (! $base) {
            return null;
        }

        return collect(self::WIDTHS)
            ->map(fn ($w) => self::fileUrl("{$base}-{$w}.webp")." {$w}w")
            ->implode(', ');
    }

    /**
     * Variante JPEG 1080 px (créée à la demande) : format exigé par Instagram
     * et le plus compatible avec les API des réseaux sociaux.
     */
    public static function socialJpegUrl(?string $base): ?string
    {
        if (! $base) {
            return null;
        }
        $disk = self::disk();
        $target = "{$base}-social.jpg";
        if (! $disk->exists($target)) {
            $bytes = rescue(fn () => $disk->get("{$base}-1600.webp"), null, false);
            $image = $bytes ? @imagecreatefromstring($bytes) : false; // lecture indépendante du disque (local ou S3)
            if (! $image) {
                return null;
            }
            $w = imagesx($image);
            $h = imagesy($image);
            $nw = min(1080, $w);
            $nh = (int) round($h * $nw / $w);
            $canvas = imagecreatetruecolor($nw, $nh);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
            ob_start();
            imagejpeg($canvas, null, 88);
            $disk->put($target, (string) ob_get_clean());
            unset($canvas); // libère l’image (imagedestroy() est obsolète depuis PHP 8.5)
            unset($image); // libère l’image (imagedestroy() est obsolète depuis PHP 8.5)
        }

        return self::fileUrl($target);
    }

    /** @return list<string> */
    public static function variantPaths(string $base): array
    {
        return [...array_map(fn ($w) => "{$base}-{$w}.webp", array_values(self::WIDTHS)), "{$base}-social.jpg"];
    }
}
