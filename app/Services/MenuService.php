<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Menus du site public : construction (mise en cache) à partir de menu_items.
 * Une page dépubliée ou une route inconnue disparaît du menu sans erreur.
 */
class MenuService
{
    /**
     * @return list<array{label: string, url: string, active: list<string>, icon: ?string, new_tab: bool, current: bool, children: list<array>}>
     */
    public function tree(string $location): array
    {
        $items = Cache::rememberForever("menu.$location", function () use ($location) {
            if (! Schema::hasTable('menu_items')) {
                return [];
            }
            $all = MenuItem::query()->where('location', $location)->where('is_visible', true)->with('page')->orderBy('sort_order')->orderBy('id')->get();

            return $all->whereNull('parent_id')->map(fn ($item) => $this->node($item, $all))->filter()->values()->all();
        });

        // État « actif » calculé à chaque requête (le cache ne contient que la structure).
        return array_map(function ($item) {
            $item['children'] = array_map(fn ($c) => $c + ['current' => url()->current() === $c['url']], $item['children']);
            $item['current'] = (bool) ($item['active'] && request()->routeIs(...$item['active']));

            return $item;
        }, $items);
    }

    public function flush(): void
    {
        foreach (array_keys(config('navigation.locations')) as $location) {
            Cache::forget("menu.$location");
        }
    }

    private function node(MenuItem $item, $all): ?array
    {
        $children = [];
        foreach ($all->where('parent_id', $item->id) as $child) {
            if ($child->type === 'auto_pages') {
                foreach ($this->institutionPages() as $page) {
                    $children[] = ['label' => $page->title, 'url' => route('institution.show', $page), 'icon' => $page->icon ?: 'file-text', 'new_tab' => false, 'active' => ['institution.*'], 'children' => []];
                }

                continue;
            }
            if ($node = $this->resolve($child)) {
                $children[] = $node + ['children' => []];
            }
        }
        $node = $this->resolve($item);
        if (! $node) {
            return null;
        }
        $active = array_values(array_unique([...$node['active'], ...array_merge([], ...array_column($children, 'active'))]));

        return ['active' => $active, 'children' => $children] + $node;
    }

    private function resolve(MenuItem $item): ?array
    {
        if ($item->type === 'route' && str_starts_with((string) $item->route, 'appointments.') && ! \App\Support\Modules::enabled('appointments')) {
            return null;
        }
        [$url, $active] = match ($item->type) {
            'route' => Route::has((string) $item->route) && isset(config('navigation.routes')[$item->route])
                ? [route($item->route), config('navigation.routes')[$item->route][1]] : [null, []],
            'page' => $item->page && $item->page->isPublished() ? [$item->page->publicUrl(), []] : [null, []],
            'url' => [$item->url, []],
            default => [null, []],
        };

        return $url ? ['label' => $item->label, 'url' => $url, 'icon' => $item->icon, 'new_tab' => $item->new_tab, 'active' => $active] : null;
    }

    private function institutionPages()
    {
        return Page::query()->published()->where('section', 'institution')->where('slug', '!=', 'presentation')->orderBy('sort_order')->get(['id', 'title', 'slug', 'icon']);
    }

    /** Menus par défaut (installation, ou « Rétablir le menu par défaut »). */
    public static function seedDefaults(?string $only = null): void
    {
        foreach (config('navigation.defaults') as $location => $items) {
            if ($only && $only !== $location) {
                continue;
            }
            DB::table('menu_items')->where('location', $location)->delete();
            foreach ($items as $i => $item) {
                $parent = self::insert($location, $item, null, $i);
                foreach ($item['children'] ?? [] as $j => $child) {
                    self::insert($location, $child, $parent, $j);
                }
            }
        }
        Cache::forget('menu.header');
        Cache::forget('menu.footer');
    }

    private static function insert(string $location, array $item, ?int $parent, int $order): int
    {
        return DB::table('menu_items')->insertGetId([
            'location' => $location, 'parent_id' => $parent, 'label' => $item['label'], 'type' => $item['type'],
            'route' => $item['route'] ?? null, 'url' => $item['url'] ?? null, 'icon' => $item['icon'] ?? null,
            'new_tab' => false, 'is_visible' => true, 'sort_order' => $order, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
