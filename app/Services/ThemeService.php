<?php

namespace App\Services;

use App\Models\Theme;
use App\Support\SvgSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Personnalisation du site public sans redéploiement.
 *
 * Le thème est stocké en base (versions) ; ses jetons sont validés puis
 * convertis en variables CSS injectées dans les pages publiques. Les
 * composants consomment ces variables (resources/css/theme.css).
 */
class ThemeService
{
    private const CACHE_KEY = 'theme.published';

    public const FONTS = [
        'atkinson' => ['label' => 'Atkinson Hyperlegible (très lisible)', 'css' => '"Atkinson Hyperlegible Next Variable", system-ui, sans-serif'],
        'manrope' => ['label' => 'Manrope (géométrique)', 'css' => '"Manrope Variable", system-ui, sans-serif'],
        'inter' => ['label' => 'Inter (neutre)', 'css' => '"Inter Variable", system-ui, sans-serif'],
        'source-serif' => ['label' => 'Source Serif 4 (à empattements)', 'css' => '"Source Serif 4 Variable", Georgia, serif'],
        'system' => ['label' => 'Police du système', 'css' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
    ];

    public const RADII = [
        'none' => ['label' => 'Aucun (angles droits)', 'scale' => [0, 0, 0, 0]],
        'small' => ['label' => 'Léger', 'scale' => [0.125, 0.25, 0.375, 0.5]],
        'medium' => ['label' => 'Moyen', 'scale' => [0.25, 0.375, 0.5, 0.75]],
        'large' => ['label' => 'Prononcé', 'scale' => [0.375, 0.5, 0.75, 1]],
    ];

    public const BUTTON_STYLES = ['pill' => 'Pilule (entièrement arrondi)', 'rounded' => 'Arrondi', 'square' => 'Carré'];

    public const CARD_STYLES = ['bordered' => 'Bordure fine', 'elevated' => 'Ombre portée', 'flat' => 'À plat (sans bordure)'];

    public const DENSITIES = ['compact' => 'Compacte', 'comfortable' => 'Confortable'];

    public const COLORS = [
        'color_primary' => 'Couleur principale',
        'color_secondary' => 'Couleur secondaire',
        'color_accent' => 'Couleur d’accentuation',
        'color_heading' => 'Couleur des titres',
        'color_text' => 'Couleur des textes',
        'color_background' => 'Arrière-plan',
        'color_surface' => 'Surfaces et sections alternées',
        'color_border' => 'Bordures',
        'color_footer' => 'Pied de page et bandeaux sombres',
    ];

    /** Thème par défaut de l'entreprise cliente (CEMESSAF). */
    public const DEFAULTS = [
        'color_primary' => '#0b5563', 'color_secondary' => '#1f6f4a', 'color_accent' => '#c0392b',
        'color_heading' => '#10282e', 'color_text' => '#263e43', 'color_background' => '#ffffff',
        'color_surface' => '#f2f6f6', 'color_border' => '#d3dfe0', 'color_footer' => '#0a2e35',
        'font_body' => 'atkinson', 'font_heading' => 'atkinson',
        'radius' => 'medium', 'button_style' => 'pill', 'card_style' => 'bordered', 'density' => 'compact',
    ];

    public const LOGO_SLOTS = [
        'main' => 'Logo principal',
        'secondary' => 'Logo secondaire (compact)',
        'dark' => 'Logo pour fonds sombres',
        'favicon' => 'Favicon',
    ];

    /** Version publiée (mise en cache). */
    public function published(): ?Theme
    {
        if (! Schema::hasTable('themes')) {
            return null;
        }

        return Cache::rememberForever(self::CACHE_KEY, fn () => Theme::query()->where('status', 'published')->latest('published_at')->first());
    }

    public function draft(): Theme
    {
        return Theme::query()->where('status', 'draft')->latest('id')->first()
            ?? Theme::create([
                'status' => 'draft',
                'tokens' => $this->published()?->tokens ?? self::DEFAULTS,
                'logos' => $this->published()?->logos ?? [],
                'created_by' => auth()->id(),
            ]);
    }

    /** @return array<string, string> */
    public function tokens(?Theme $theme = null): array
    {
        return array_merge(self::DEFAULTS, $this->validate(($theme ?? $this->published())?->tokens ?? []));
    }

    /**
     * Ne conserve que des valeurs valides (couleurs hexadécimales, clés connues).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public function validate(array $input): array
    {
        $clean = [];
        foreach (array_keys(self::COLORS) as $key) {
            $value = strtolower(trim((string) ($input[$key] ?? '')));
            if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $value)) {
                $clean[$key] = strlen($value) === 4 ? '#'.$value[1].$value[1].$value[2].$value[2].$value[3].$value[3] : $value;
            }
        }
        foreach (['font_body' => self::FONTS, 'font_heading' => self::FONTS, 'radius' => self::RADII, 'button_style' => self::BUTTON_STYLES, 'card_style' => self::CARD_STYLES, 'density' => self::DENSITIES] as $key => $options) {
            if (isset($input[$key]) && array_key_exists($input[$key], $options)) {
                $clean[$key] = $input[$key];
            }
        }

        return $clean;
    }

    /** Variables CSS pour un jeu de jetons. @return array<string, string> */
    public function cssVariables(array $t): array
    {
        $t = array_merge(self::DEFAULTS, $this->validate($t));
        [$r1, $r2, $r3, $r4] = self::RADII[$t['radius']]['scale'];

        return [
            '--brand-primary' => $t['color_primary'],
            '--brand-on-primary' => $this->readableOn($t['color_primary']),
            '--brand-secondary' => $t['color_secondary'],
            '--brand-on-secondary' => $this->readableOn($t['color_secondary']),
            '--brand-accent' => $t['color_accent'],
            '--brand-on-accent' => $this->readableOn($t['color_accent']),
            '--ink-strong' => $t['color_heading'],
            '--ink-body' => $t['color_text'],
            '--surface-page' => $t['color_background'],
            '--surface-card' => $t['card_style'] === 'flat' ? $t['color_surface'] : $t['color_background'],
            '--surface-muted' => $t['color_surface'],
            '--surface-inverse' => $t['color_footer'],
            '--border-default' => $t['color_border'],
            '--font-family-primary' => self::FONTS[$t['font_body']]['css'],
            '--font-family-heading' => self::FONTS[$t['font_heading']]['css'],
            '--border-radius-sm' => $r1.'rem',
            '--border-radius-md' => $r2.'rem',
            '--border-radius-lg' => $r3.'rem',
            '--border-radius-xl' => $r4.'rem',
            '--button-radius' => match ($t['button_style']) { 'pill' => '999px', 'rounded' => $r2 ? $r2.'rem' : '0.375rem', default => '0' },
            '--card-border' => $t['card_style'] === 'flat' ? '0 solid transparent' : '1px solid '.$t['color_border'],
            '--card-shadow' => $t['card_style'] === 'elevated' ? '0 6px 18px -10px rgb(0 0 0 / 30%)' : 'none',
            '--space-unit' => $t['density'] === 'comfortable' ? '0.25rem' : '0.2rem',
            '--card-padding' => $t['density'] === 'comfortable' ? '1rem' : '0.75rem',
        ];
    }

    public function css(array $tokens): string
    {
        $vars = collect($this->cssVariables($tokens))->map(fn ($v, $k) => $k.':'.$v)->implode(';');

        return ':root{'.$vars.'}';
    }

    /** CSS du thème publié (mis en cache avec la version). */
    public function publishedCss(): string
    {
        return $this->css($this->tokens());
    }

    /** Couleur de texte lisible (blanc ou encre) sur un fond donné. */
    public function readableOn(string $hex): string
    {
        // dd($this->contrast($hex, '#ffffff'), $this->contrast($hex, '#111111'));
        // return $this->contrast($hex, '#ffffff') >= $this->contrast($hex, '#111111') ? '#ffffff' : '#111111';
        return $this->contrast($hex, '#ffffff') >= 3.5 ? '#ffffff' : '#111111';
    }

    public function contrast(string $a, string $b): float
    {
        $l1 = $this->luminance($a);
        $l2 = $this->luminance($b);

        return round((max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05), 2);
    }

    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $rgb = array_map(fn ($c) => hexdec($c) / 255, str_split(strlen($hex) === 3 ? $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2] : $hex, 2));
        $lin = array_map(fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);

        return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
    }

    /**
     * Contrôles d'accessibilité (WCAG 2.2 AA) : avertissements non bloquants.
     *
     * @return list<string>
     */
    public function contrastWarnings(array $tokens): array
    {
        $t = array_merge(self::DEFAULTS, $this->validate($tokens));
        $checks = [
            ['color_text', 'color_background', 3.5, 'Texte sur l’arrière-plan'],
            ['color_heading', 'color_background', 3.5, 'Titres sur l’arrière-plan'],
            ['color_primary', 'color_background', 3.0, 'Couleur principale (liens, boutons) sur l’arrière-plan'],
            ['color_text', 'color_surface', 3.5, 'Texte sur les surfaces'],
        ];
        $warnings = [];
        foreach ($checks as [$fg, $bg, $min, $label]) {
            $ratio = $this->contrast($t[$fg], $t[$bg]);
            if ($ratio < $min) {
                $warnings[] = "{$label} : contraste {$ratio}:1, minimum recommandé {$min}:1.";
            }
        }
        $onPrimary = $this->contrast($t['color_primary'], $this->readableOn($t['color_primary']));
        if ($onPrimary < 3.5) {
            $warnings[] = "Texte des boutons principaux : contraste {$onPrimary}:1, minimum recommandé 3.5:1.";
        }

        return $warnings;
    }

    /**
     * Enregistre un logo dans le brouillon. Images JPEG/PNG/WebP optimisées ;
     * SVG assaini (+ version animable pour le splash).
     */
    public function storeLogo(Theme $draft, string $slot, UploadedFile $file): void
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $disk = Storage::disk('public');
        $base = 'branding/'.Str::uuid()->toString();
        $logos = $draft->logos ?? [];

        if (in_array($mime, ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain'], true) || str_ends_with(strtolower($file->getClientOriginalName()), '.svg')) {
            $raw = (string) file_get_contents($file->getRealPath());
            $disk->put($base.'.svg', SvgSanitizer::sanitize($raw));
            $disk->put($base.'-trace.svg', SvgSanitizer::sanitize($raw, true));
            $entry = ['type' => 'svg', 'path' => $base.'.svg', 'trace' => $base.'-trace.svg'];
        } elseif (in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            $entry = ['type' => 'raster', 'path' => $base.'.png'];
            $this->writePng($file->getRealPath(), $mime, $disk->path($base.'.png'), $slot === 'favicon' ? 512 : 800);
            if ($slot === 'favicon') {
                $this->writePng($file->getRealPath(), $mime, $disk->path($base.'-32.png'), 32, true);
                $this->writePng($file->getRealPath(), $mime, $disk->path($base.'-180.png'), 180, true);
                $entry += ['png32' => $base.'-32.png', 'png180' => $base.'-180.png'];
            }
        } else {
            throw new InvalidArgumentException('Format de logo non autorisé (SVG, PNG, JPEG ou WebP).');
        }

        $logos[$slot] = $entry;
        $draft->update(['logos' => $logos]);
    }

    public function removeLogo(Theme $draft, string $slot): void
    {
        $logos = $draft->logos ?? [];
        unset($logos[$slot]);
        $draft->update(['logos' => $logos]);
    }

    /** Ré-encode en PNG (transparence conservée, métadonnées supprimées). */
    private function writePng(string $source, string $mime, string $target, int $maxWidth, bool $square = false): void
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
        @mkdir(dirname($target), 0755, true);
        imagepng($canvas, $target, 9);
        imagedestroy($canvas);
        imagedestroy($img);
    }

    /** Publie le brouillon ; l'ancienne version publiée est archivée (10 conservées). */
    public function publish(Theme $draft): Theme
    {
        Theme::query()->where('status', 'published')->update(['status' => 'archived']);
        $draft->update(['status' => 'published', 'published_at' => now(), 'tokens' => $this->tokens($draft)]);
        Theme::query()->where('status', 'archived')->orderByDesc('published_at')->skip(10)->take(100)->get()->each->delete();
        $this->flush();

        return $draft;
    }

    /** Remplace le brouillon par une version archivée ou par le thème par défaut. */
    public function restoreInto(Theme $draft, ?Theme $version): Theme
    {
        $draft->update([
            'tokens' => $version?->tokens ?? self::DEFAULTS,
            'logos' => $version ? ($version->logos ?? []) : ($draft->logos ?? []),
        ]);

        return $draft;
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('theme.css');
    }

    /** URL publique d'un logo de la version donnée. */
    public function logoUrl(?Theme $theme, string $slot): ?string
    {
        $path = $theme?->logos[$slot]['path'] ?? null;

        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** SVG animable (tracé) du logo principal, déjà assaini. */
    public function traceSvg(?Theme $theme): ?string
    {
        $path = $theme?->logos['main']['trace'] ?? null;

        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->get($path) : null;
    }
}
