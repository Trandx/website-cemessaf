<?php

namespace App\Services;

use App\Models\Theme;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Personnalisation du site public sans redéploiement.
 *
 * Le thème est stocké en base (versions) ; ses jetons sont validés puis
 * convertis en variables CSS injectées dans les pages publiques. Les
 * composants consomment ces variables (resources/css/theme.css).
 *
 * Périmètre : couleurs, typographie, apparence des composants, modes clair et sombre.
 * Les logos, le nom et le slogan relèvent de l'identité visuelle (IdentityService).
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

    /** Palette du mode sombre. */
    public const DARK_COLORS = [
        'dark_primary' => 'Couleur principale',
        'dark_heading' => 'Couleur des titres',
        'dark_text' => 'Couleur des textes',
        'dark_background' => 'Arrière-plan',
        'dark_surface' => 'Surfaces',
        'dark_border' => 'Bordures',
    ];

    public const SCHEMES = [
        'light' => 'Clair',
        'dark' => 'Sombre',
        'auto' => 'Automatique (selon le réglage de l’appareil du visiteur)',
    ];

    /** Thème par défaut de l'entreprise cliente (CEMESSAF). */
    public const DEFAULTS = [
        'color_primary' => '#0b5563', 'color_secondary' => '#1f6f4a', 'color_accent' => '#c0392b',
        'color_heading' => '#10282e', 'color_text' => '#263e43', 'color_background' => '#ffffff',
        'color_surface' => '#f2f6f6', 'color_border' => '#d3dfe0', 'color_footer' => '#0a2e35',
        'font_body' => 'atkinson', 'font_heading' => 'atkinson',
        'radius' => 'medium', 'button_style' => 'pill', 'card_style' => 'bordered', 'density' => 'compact',
        'color_scheme' => 'light',
        'dark_primary' => '#5fb3c2', 'dark_heading' => '#eef4f4', 'dark_text' => '#cfdcdd',
        'dark_background' => '#071c20', 'dark_surface' => '#0b252a', 'dark_border' => '#1d3f46',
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
        foreach ([...array_keys(self::COLORS), ...array_keys(self::DARK_COLORS)] as $key) {
            $value = strtolower(trim((string) ($input[$key] ?? '')));
            if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $value)) {
                $clean[$key] = strlen($value) === 4 ? '#'.$value[1].$value[1].$value[2].$value[2].$value[3].$value[3] : $value;
            }
        }
        foreach (['font_body' => self::FONTS, 'font_heading' => self::FONTS, 'radius' => self::RADII, 'button_style' => self::BUTTON_STYLES, 'card_style' => self::CARD_STYLES, 'density' => self::DENSITIES, 'color_scheme' => self::SCHEMES] as $key => $options) {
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

    /** Variables CSS du mode sombre. @return array<string, string> */
    public function darkVariables(array $t): array
    {
        $t = array_merge(self::DEFAULTS, $this->validate($t));

        return [
            '--brand-primary' => $t['dark_primary'],
            '--brand-on-primary' => $this->readableOn($t['dark_primary']),
            '--brand-secondary' => 'color-mix(in oklab, '.$t['color_secondary'].', white 35%)',
            '--brand-accent' => 'color-mix(in oklab, '.$t['color_accent'].', white 30%)',
            '--ink-strong' => $t['dark_heading'],
            '--ink-body' => $t['dark_text'],
            '--surface-page' => $t['dark_background'],
            '--surface-card' => $t['card_style'] === 'flat' ? $t['dark_surface'] : 'color-mix(in oklab, '.$t['dark_background'].', white 4%)',
            '--surface-muted' => $t['dark_surface'],
            '--surface-inverse' => 'color-mix(in oklab, '.$t['dark_background'].', black 45%)',
            '--border-default' => $t['dark_border'],
            '--card-border' => $t['card_style'] === 'flat' ? '0 solid transparent' : '1px solid '.$t['dark_border'],
            'color-scheme' => 'dark',
        ];
    }

    /**
     * Feuille de style du thème : mode clair, mode sombre (forcé, automatique ou
     * activable via data-theme="dark").
     */
    public function css(array $tokens): string
    {
        $t = array_merge(self::DEFAULTS, $this->validate($tokens));
        $join = fn (array $vars) => collect($vars)->map(fn ($v, $k) => $k.':'.$v)->implode(';');
        $light = $join($this->cssVariables($t));
        $dark = $join($this->darkVariables($t));

        return match ($t['color_scheme']) {
            'dark' => ':root{'.$light.';'.$dark.'}',
            'auto' => ':root{'.$light.'}@media (prefers-color-scheme: dark){:root{'.$dark.'}}[data-theme="dark"]{'.$dark.'}',
            default => ':root{'.$light.'}[data-theme="dark"]{'.$dark.'}',
        };
    }

    /** Mode d'affichage du thème publié. */
    public function scheme(?array $tokens = null): string
    {
        return ($tokens ? array_merge(self::DEFAULTS, $this->validate($tokens)) : $this->tokens())['color_scheme'];
    }

    /** CSS du thème publié (mis en cache avec la version). */
    public function publishedCss(): string
    {
        return $this->css($this->tokens());
    }

    /** Couleur de texte lisible (blanc ou encre) sur un fond donné. */
    public function readableOn(string $hex): string
    {
        //dd($this->contrast($hex, '#ffffff'), $this->contrast($hex, '#111111'));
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
            ['color_text', 'color_background', 4.5, 'Texte sur l’arrière-plan'],
            ['color_heading', 'color_background', 4.5, 'Titres sur l’arrière-plan'],
            ['color_primary', 'color_background', 3.0, 'Couleur principale (liens, boutons) sur l’arrière-plan'],
            ['color_text', 'color_surface', 4.5, 'Texte sur les surfaces'],
        ];
        if ($t['color_scheme'] !== 'light') {
            array_push($checks,
                ['dark_text', 'dark_background', 4.5, 'Mode sombre : texte sur l’arrière-plan'],
                ['dark_heading', 'dark_background', 4.5, 'Mode sombre : titres sur l’arrière-plan'],
                ['dark_primary', 'dark_background', 3.0, 'Mode sombre : couleur principale sur l’arrière-plan'],
                ['dark_text', 'dark_surface', 4.5, 'Mode sombre : texte sur les surfaces'],
            );
        }
        $warnings = [];
        foreach ($checks as [$fg, $bg, $min, $label]) {
            $ratio = $this->contrast($t[$fg], $t[$bg]);
            if ($ratio < $min) {
                $warnings[] = "{$label} : contraste {$ratio}:1, minimum recommandé {$min}:1.";
            }
        }
        $onPrimary = $this->contrast($t['color_primary'], $this->readableOn($t['color_primary']));
        if ($onPrimary < 4.5) {
            $warnings[] = "Texte des boutons principaux : contraste {$onPrimary}:1, minimum recommandé 4.5:1.";
        }

        return $warnings;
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
        $draft->update(['tokens' => $version?->tokens ?? self::DEFAULTS]);

        return $draft;
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('theme.css');
    }
}
