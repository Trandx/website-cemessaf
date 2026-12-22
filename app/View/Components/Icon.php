<?php

namespace App\View\Components;

use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * Icône Lucide rendue côté serveur (SVG en ligne, sans JavaScript).
 *
 * Usage : <x-icon name="phone" class="size-5" />
 * Taille et épaisseur proviennent du thème (--icon-size, --icon-stroke)
 * sauf surcharge explicite. Les icônes disponibles sont listées dans
 * resources/icons/icons.json (synchronisation : npm run icons).
 */
class Icon extends Component
{
    /** @var array<string, string> */
    private static array $cache = [];

    public function __construct(
        public string $name,
        public ?string $label = null,
    ) {}

    public static function svg(string $name): string
    {
        if (! isset(self::$cache[$name])) {
            if (! preg_match('/^[a-z0-9-]+$/', $name)) {
                throw new InvalidArgumentException("Nom d'icône invalide : {$name}");
            }
            $path = resource_path("icons/lucide/{$name}.svg");
            self::$cache[$name] = is_file($path) ? trim((string) file_get_contents($path)) : '';
        }

        return self::$cache[$name];
    }

    /** @return list<string> */
    public static function available(): array
    {
        return json_decode((string) file_get_contents(resource_path('icons/icons.json')), true) ?: [];
    }

    public function render(): \Closure
    {
        return function (array $data) {
            $svg = self::svg($this->name);
            if ($svg === '') {
                return '';
            }
            $attributes = $data['attributes']->class(['icon']);
            $a11y = $this->label
                ? 'role="img" aria-label="'.e($this->label).'"'
                : 'aria-hidden="true" focusable="false"';

            return preg_replace('/^<svg\b/', '<svg '.$attributes->toHtml().' '.$a11y, $svg, 1);
        };
    }
}
