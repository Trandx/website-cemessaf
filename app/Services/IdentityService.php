<?php

namespace App\Services;

use App\Models\MediaFile;
use App\Support\Media;
use App\Support\Settings;
use App\Support\SvgSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Identité visuelle de l'organisation : nom, slogan, logos, favicon, image de partage
 * et ressources institutionnelles. Distincte du thème (couleurs, typographie, modes),
 * elle s'applique dès l'enregistrement et n'est pas versionnée avec le thème.
 *
 * Les fichiers sont stockés sur le disque des médias (local ou RustFS/S3).
 */
class IdentityService
{
    public const LOGO_SLOTS = [
        'main' => 'Logo principal',
        'secondary' => 'Logo secondaire (compact)',
        'dark' => 'Logo pour fonds sombres',
        'favicon' => 'Favicon',
    ];

    public const IMAGE_SLOTS = [
        'share' => 'Image de partage (réseaux sociaux)',
    ];

    public const TEXT_FIELDS = ['site_name', 'site_full_name', 'tagline'];

    private const SETTING = 'brand_logos';

    /** @return array<string, array> */
    public function logos(): array
    {
        return Cache::rememberForever('identity.logos', fn () => json_decode((string) Settings::get(self::SETTING, '[]'), true) ?: []);
    }

    public function flush(): void
    {
        Cache::forget('identity.logos');
        Cache::forget('theme.css');
    }

    public function logoUrl(string $slot): ?string
    {
        return Media::fileUrl($this->logos()[$slot]['path'] ?? null);
    }

    public function logo(string $slot): ?array
    {
        return $this->logos()[$slot] ?? null;
    }

    /** SVG animable (tracé) du logo principal, déjà assaini. */
    public function traceSvg(): ?string
    {
        $path = $this->logos()['main']['trace'] ?? null;

        return $path ? Cache::remember('identity.trace.'.md5($path), 3600, fn () => rescue(fn () => Media::disk()->get($path), null, false)) : null;
    }

    /** Enregistre un logo ou une image de marque. SVG assaini, images ré-encodées en PNG. */
    public function store(string $slot, UploadedFile $file): void
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $disk = Media::disk();
        $base = 'branding/'.Str::uuid()->toString();

        if (in_array($mime, ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain'], true) || str_ends_with(strtolower($file->getClientOriginalName()), '.svg')) {
            if ($slot === 'share') {
                throw new InvalidArgumentException('L’image de partage doit être une image PNG, JPEG ou WebP (les réseaux sociaux n’acceptent pas le SVG).');
            }
            $raw = (string) file_get_contents($file->getRealPath());
            $disk->put($base.'.svg', SvgSanitizer::sanitize($raw));
            $disk->put($base.'-trace.svg', SvgSanitizer::sanitize($raw, true));
            $entry = ['type' => 'svg', 'path' => $base.'.svg', 'trace' => $base.'-trace.svg'];
        } elseif (in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            $entry = ['type' => 'raster', 'path' => $base.'.png'];
            $disk->put($base.'.png', $this->png($file->getRealPath(), $mime, match ($slot) { 'favicon' => 512, 'share' => 1200, default => 800 }));
            if ($slot === 'favicon') {
                $disk->put($base.'-32.png', $this->png($file->getRealPath(), $mime, 32, true));
                $disk->put($base.'-180.png', $this->png($file->getRealPath(), $mime, 180, true));
                $entry += ['png32' => $base.'-32.png', 'png180' => $base.'-180.png'];
            }
        } else {
            throw new InvalidArgumentException('Format non autorisé (SVG, PNG, JPEG ou WebP).');
        }

        $logos = $this->logos();
        $previous = $logos[$slot] ?? null;
        $logos[$slot] = $entry;
        $this->save($logos);
        $this->deleteFiles($previous);
    }

    public function remove(string $slot): void
    {
        $logos = $this->logos();
        $previous = $logos[$slot] ?? null;
        unset($logos[$slot]);
        $this->save($logos);
        $this->deleteFiles($previous);
    }

    /** @param array<string, array> $logos */
    public function save(array $logos): void
    {
        Settings::put([self::SETTING => json_encode($logos, JSON_UNESCAPED_SLASHES)]);
        $this->flush();
    }

    /** Ressources institutionnelles : fichiers de la médiathèque proposés au téléchargement (kit presse, chartes…). */
    public function resources(): \Illuminate\Support\Collection
    {
        $ids = json_decode((string) Settings::get('brand_resources', '[]'), true) ?: [];

        return MediaFile::query()->whereIn('id', $ids)->get()->sortBy(fn ($f) => array_search($f->id, $ids))->values();
    }

    private function deleteFiles(?array $entry): void
    {
        if (! $entry) {
            return;
        }
        $paths = array_values(array_filter([$entry['path'] ?? null, $entry['trace'] ?? null, $entry['png32'] ?? null, $entry['png180'] ?? null]));
        // Une version archivée du thème (avant la séparation) peut encore pointer vers ces fichiers.
        $used = collect($paths)->contains(fn ($p) => app(MediaUsage::class)->references($p) !== []);
        if (! $used) {
            Media::disk()->delete($paths);
        }
    }

    /** Ré-encode en PNG (transparence conservée, métadonnées supprimées). */
    private function png(string $source, string $mime, int $maxWidth, bool $square = false): string
    {
        $img = match ($mime) { 'image/png' => @imagecreatefrompng($source), 'image/jpeg' => @imagecreatefromjpeg($source), 'image/webp' => @imagecreatefromwebp($source) };
        if (! $img) {
            throw new InvalidArgumentException('Image illisible.');
        }
        $w = imagesx($img);
        $h = imagesy($img);
        if ($square) {
            $side = $maxWidth;
            $scale = min($side / $w, $side / $h);
            [$nw, $nh] = [(int) round($w * $scale), (int) round($h * $scale)];
            $canvas = imagecreatetruecolor($side, $side);
            imagealphablending($canvas, false);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            imagesavealpha($canvas, true);
            imagealphablending($canvas, true);
            imagecopyresampled($canvas, $img, intdiv($side - $nw, 2), intdiv($side - $nh, 2), 0, 0, $nw, $nh, $w, $h);
        } else {
            $nw = min($maxWidth, $w);
            $nh = (int) round($h * $nw / $w);
            $canvas = imagecreatetruecolor($nw, $nh);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        }
        ob_start();
        imagepng($canvas, null, 9);
        unset($canvas); // libère l’image (imagedestroy() est obsolète depuis PHP 8.5)
        unset($img); // libère l’image (imagedestroy() est obsolète depuis PHP 8.5)

        return (string) ob_get_clean();
    }
}
