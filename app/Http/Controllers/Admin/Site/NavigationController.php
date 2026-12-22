<?php

namespace App\Http\Controllers\Admin\Site;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\MenuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/** Site web › Navigation : menus de l'en-tête et du pied de page (deux niveaux). */
class NavigationController extends Controller
{
    use HandlesContent;

    public function __construct(private MenuService $menus) {}

    public function edit(Request $request): View
    {
        $this->authorize('structure.manage');
        $location = $this->location($request->query('menu'));

        return view('admin.site.navigation', [
            'location' => $location,
            'items' => MenuItem::query()->where('location', $location)->whereNull('parent_id')->with('children.children')->orderBy('sort_order')->orderBy('id')->get(),
            'pages' => Page::query()->orderBy('section')->orderBy('title')->get(['id', 'title', 'section', 'status', 'published_at']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('structure.manage');
        $location = $this->location($request->input('location'));
        $existing = MenuItem::query()->where('location', $location)->get()->keyBy('id');

        $validator = validator($request->all(), [
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer'],
            'items.*.parent_id' => ['nullable', 'integer'],
            'items.*.sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'items.*.label' => ['required', 'string', 'max:80'],
            'items.*.type' => ['required', Rule::in(array_keys(MenuItem::TYPES))],
            'items.*.route' => ['nullable', Rule::in(array_keys(config('navigation.routes')))],
            'items.*.page_id' => ['nullable', 'integer', Rule::exists('pages', 'id')],
            'items.*.url' => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https://|mailto:|tel:)#'],
            'items.*.icon' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/'],
            'items.*.new_tab' => ['nullable', 'boolean'],
            'items.*.is_visible' => ['nullable', 'boolean'],
        ], [
            'items.*.url.regex' => 'Adresse invalide : chemin du site (/…), https://, mailto: ou tel:.',
            'items.*.label.required' => 'Chaque lien doit avoir un libellé.',
        ], ['items.*.label' => 'libellé', 'items.*.url' => 'adresse']);
        $validator->after(function (Validator $v) use ($request, $existing) {
            foreach ((array) $request->input('items') as $key => $row) {
                $item = $existing->get((int) ($row['id'] ?? 0));
                if (! $item) {
                    $v->errors()->add("items.$key.id", 'Lien inconnu : rechargez la page.');
                    continue;
                }
                $type = $row['type'] ?? '';
                if ($type === 'route' && blank($row['route'] ?? null)) {
                    $v->errors()->add("items.$key.route", 'Choisissez la page du site.');
                } elseif ($type === 'page' && blank($row['page_id'] ?? null)) {
                    $v->errors()->add("items.$key.page_id", 'Choisissez la page de contenu.');
                } elseif ($type === 'url' && blank($row['url'] ?? null)) {
                    $v->errors()->add("items.$key.url", 'Indiquez l’adresse.');
                }
                $parent = $row['parent_id'] ?? null;
                if ($parent && (! $existing->has((int) $parent) || (int) $parent === $item->id || $existing[(int) $parent]->parent_id)) {
                    $v->errors()->add("items.$key.parent_id", 'Parent invalide : deux niveaux de menu au maximum.');
                }
                if ($type === 'auto_pages' && ! $parent) {
                    $v->errors()->add("items.$key.type", 'La liste automatique des pages doit être placée dans un sous-menu.');
                }
            }
        });
        $data = $validator->validate();

        DB::transaction(function () use ($data, $existing) {
            foreach ($data['items'] as $row) {
                $item = $existing[(int) $row['id']];
                $type = $row['type'];
                $item->fill([
                    'label' => $row['label'], 'type' => $type, 'sort_order' => (int) $row['sort_order'],
                    'parent_id' => $row['parent_id'] ?? null,
                    'route' => $type === 'route' ? $row['route'] : null,
                    'page_id' => $type === 'page' ? $row['page_id'] : null,
                    'url' => $type === 'url' ? $row['url'] : null,
                    'icon' => $row['icon'] ?? null,
                    'new_tab' => (bool) ($row['new_tab'] ?? false),
                    'is_visible' => (bool) ($row['is_visible'] ?? false),
                ])->save();
            }
            // Un lien devenu enfant ne peut plus avoir d'enfants : ceux-ci remontent au premier niveau.
            MenuItem::query()->whereIn('parent_id', MenuItem::query()->whereNotNull('parent_id')->pluck('id'))->update(['parent_id' => null]);
        });
        $this->menus->flush();
        $this->audit('navigation.updated', 'Menu « '.config("navigation.locations.$location").' » enregistré');

        return redirect()->route('admin.site.navigation.edit', ['menu' => $location])->with('success', 'Menu enregistré : il est visible sur le site.');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('structure.manage');
        $location = $this->location($request->input('location'));
        $item = MenuItem::query()->create([
            'location' => $location, 'label' => 'Nouveau lien', 'type' => 'route', 'route' => 'home', 'is_visible' => false,
            'sort_order' => (int) MenuItem::query()->where('location', $location)->whereNull('parent_id')->max('sort_order') + 1,
        ]);
        $this->menus->flush();

        return redirect()->to(route('admin.site.navigation.edit', ['menu' => $location]).'#menu-item-'.$item->id)
            ->with('success', 'Lien ajouté en fin de menu, masqué. Réglez-le, cochez « Visible », puis enregistrez.');
    }

    public function destroy(MenuItem $item): RedirectResponse
    {
        $this->authorize('structure.manage');
        $location = $item->location;
        $item->delete(); // les sous-liens sont supprimés avec lui
        $this->menus->flush();
        $this->audit('navigation.item_deleted', "Lien de menu « {$item->label} » supprimé");

        return redirect()->route('admin.site.navigation.edit', ['menu' => $location])->with('success', "Lien « {$item->label} » supprimé.");
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->authorize('structure.manage');
        $location = $this->location($request->input('location'));
        MenuService::seedDefaults($location);
        $this->audit('navigation.reset', 'Menu « '.config("navigation.locations.$location").' » rétabli par défaut');

        return redirect()->route('admin.site.navigation.edit', ['menu' => $location])->with('success', 'Menu par défaut rétabli.');
    }

    private function location(?string $value): string
    {
        return array_key_exists((string) $value, config('navigation.locations')) ? $value : 'header';
    }
}
