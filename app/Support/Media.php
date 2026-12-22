<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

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

    public static function url(?string $base, string $size = 'md'): ?string
    {
        if (! $base) {
            return null;
        }
        $width = self::WIDTHS[$size] ?? self::WIDTHS['md'];

        return Storage::disk('public')->url("{$base}-{$width}.webp");
    }

    public static function srcset(?string $base): ?string
    {
        if (! $base) {
            return null;
        }

        return collect(self::WIDTHS)
            ->map(fn ($w) => Storage::disk('public')->url("{$base}-{$w}.webp")." {$w}w")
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
        $disk = Storage::disk('public');
        $target = "{$base}-social.jpg";
        if (! $disk->exists($target)) {
            $source = $disk->path("{$base}-1600.webp");
            $image = is_file($source) ? @imagecreatefromwebp($source) : false;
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
            imagedestroy($canvas);
            imagedestroy($image);
        }

        return $disk->url($target);
    }

    /** @return list<string> */
    public static function variantPaths(string $base): array
    {
        return [...array_map(fn ($w) => "{$base}-{$w}.webp", array_values(self::WIDTHS)), "{$base}-social.jpg"];
    }
}
