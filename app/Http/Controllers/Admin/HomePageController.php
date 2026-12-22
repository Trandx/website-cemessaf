<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\HomeSection;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Service;
use App\Models\Site;
use App\Models\Slide;
use App\Models\Video;
use App\Support\HomeLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/** Contenus › Page d'accueil : choix, ordre et réglages des sections. */
class HomePageController extends Controller
{
    use HandlesContent;

    public function edit(): View
    {
        $this->authorize('structure.manage');

        // Types ajoutés au catalogue après l'installation : créés masqués, en fin de page.
        $existing = HomeSection::query()->pluck('type')->unique();
        foreach (array_diff(array_keys(HomeLayout::TYPES), HomeLayout::REPEATABLE, $existing->all()) as $type) {
            HomeSection::query()->create(['type' => $type, 'is_visible' => false, 'sort_order' => (int) HomeSection::query()->max('sort_order') + 1]);
        }

        return view('admin.home.edit', [
            'sections' => HomeSection::query()->ordered()->get(),
            'empty' => $this->emptyTypes(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('structure.manage');
        $sections = HomeSection::query()->get()->keyBy('id');

        $validator = validator($request->all(), [
            'sections' => ['required', 'array'],
            'sections.*.id' => ['required', 'integer'],
            'sections.*.sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'sections.*.is_visible' => ['nullable', 'boolean'],
            'sections.*.title' => ['nullable', 'string', 'max:160'],
            'sections.*.lead' => ['nullable', 'string', 'max:500'],
            'sections.*.body' => ['nullable', 'string', 'max:10000'],
            'sections.*.limit' => ['nullable', 'integer'],
            'sections.*.style' => ['nullable', Rule::in(array_keys(HomeLayout::TEXT_STYLES))],
            'sections.*.button_label' => ['nullable', 'string', 'max:60', 'required_with:sections.*.button_url'],
            'sections.*.button_url' => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https://)#', 'required_with:sections.*.button_label'],
        ], [
            'sections.*.button_url.regex' => 'Le lien du bouton doit être une adresse du site (commençant par /) ou une adresse https://.',
            'sections.*.button_label.required_with' => 'Indiquez le texte du bouton.',
            'sections.*.button_url.required_with' => 'Indiquez le lien du bouton.',
        ], [
            'sections.*.title' => 'titre', 'sections.*.lead' => 'introduction', 'sections.*.body' => 'texte', 'sections.*.limit' => 'nombre d’éléments',
        ]);
        $validator->after(function (Validator $v) use ($request, $sections) {
            foreach ((array) $request->input('sections') as $key => $row) {
                $section = $sections->get((int) ($row['id'] ?? 0));
                if (! $section) {
                    $v->errors()->add("sections.$key.id", 'Section inconnue : rechargez la page.');
                    continue;
                }
                if ($limits = HomeLayout::limits($section->type)) {
                    $value = $row['limit'] ?? null;
                    if ($value !== null && $value !== '' && ((int) $value < $limits[1] || (int) $value > $limits[2])) {
                        $v->errors()->add("sections.$key.limit", "{$section->label()} : entre {$limits[1]} et {$limits[2]} éléments.");
                    }
                }
                if ($section->type === 'text' && ! empty($row['is_visible']) && blank($row['title'] ?? null) && blank($row['body'] ?? null)) {
                    $v->errors()->add("sections.$key.body", 'Un bloc de texte visible doit avoir un titre ou un texte.');
                }
            }
        });
        $data = $validator->validate();

        DB::transaction(function () use ($data, $sections) {
            foreach ($data['sections'] as $row) {
                $section = $sections[(int) $row['id']];
                $settings = $section->settings ?? [];
                if (HomeLayout::limits($section->type)) {
                    $settings['limit'] = filled($row['limit'] ?? null) ? (int) $row['limit'] : null;
                }
                if ($section->type === 'text') {
                    $settings['style'] = $row['style'] ?? 'plain';
                    $settings['button_label'] = $row['button_label'] ?? null;
                    $settings['button_url'] = $row['button_url'] ?? null;
                }
                $section->fill([
                    'sort_order' => (int) $row['sort_order'],
                    'is_visible' => (bool) ($row['is_visible'] ?? false),
                    'title' => $row['title'] ?? null,
                    'lead' => (HomeLayout::TYPES[$section->type]['lead'] ?? false) ? ($row['lead'] ?? null) : null,
                    'body' => $section->type === 'text' ? ($row['body'] ?? null) : null,
                    'settings' => array_filter($settings, fn ($v) => $v !== null && $v !== ''),
                ])->save();
            }
        });

        $visible = collect($data['sections'])->filter(fn ($r) => ! empty($r['is_visible']))->sortBy('sort_order')
            ->map(fn ($r) => $sections[(int) $r['id']]->label())->values()->all();
        $this->audit('home.updated', 'Mise à jour de la page d’accueil', null, ['ordre_visible' => $visible]);

        return redirect()->route('admin.home.edit')->with('success', 'Page d’accueil enregistrée : '.count($visible).' section(s) cochée(s). Celles sans contenu publié restent cachées sur le site.');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('structure.manage');
        $data = $request->validate(['type' => ['required', Rule::in(HomeLayout::REPEATABLE)]]);
        $section = HomeSection::query()->create([
            'type' => $data['type'], 'is_visible' => false, 'title' => 'Nouveau bloc de texte',
            'sort_order' => (int) HomeSection::query()->max('sort_order') + 1, 'settings' => ['style' => 'plain'],
        ]);
        $this->audit('home.block_added', 'Ajout d’un bloc de texte sur la page d’accueil', $section);

        return redirect()->to(route('admin.home.edit').'#section-'.$section->id)
            ->with('success', 'Bloc ajouté en fin de page, masqué. Rédigez-le, placez-le, puis cochez « Affichée » et enregistrez.');
    }

    public function destroy(HomeSection $section): RedirectResponse
    {
        $this->authorize('structure.manage');
        abort_unless($section->isRepeatable(), 403, 'Les sections du catalogue peuvent être masquées, pas supprimées.');
        $section->delete();
        $this->audit('home.block_deleted', 'Suppression du bloc « '.($section->title ?: 'sans titre').' » de la page d’accueil', $section);

        return redirect()->route('admin.home.edit')->with('success', 'Bloc supprimé.');
    }

    public function reset(): RedirectResponse
    {
        $this->authorize('structure.manage');
        DB::transaction(function () {
            HomeSection::query()->whereIn('type', HomeLayout::REPEATABLE)->update(['is_visible' => false, 'sort_order' => 900]);
            foreach (HomeLayout::defaultRows() as $row) {
                HomeSection::query()->updateOrCreate(['type' => $row['type']], $row + ['title' => null, 'lead' => null, 'body' => null, 'settings' => null]);
            }
        });
        $this->audit('home.reset', 'Page d’accueil remise dans sa composition par défaut');

        return redirect()->route('admin.home.edit')->with('success', 'Composition par défaut restaurée. Les blocs de texte sont conservés, masqués, en fin de liste.');
    }

    /** Types de section sans contenu publié : ils sont omis sur le site même s'ils sont cochés. */
    private function emptyTypes(): array
    {
        return array_keys(array_filter([
            'slides' => Slide::query()->live('home')->doesntExist(),
            'sites' => Site::query()->active()->doesntExist(),
            'news' => Post::query()->published()->news()->doesntExist(),
            'events' => Post::query()->published()->upcoming()->doesntExist(),
            'activities' => Service::query()->published()->ofKind('activity')->doesntExist(),
            'videos' => Video::query()->visible()->doesntExist(),
            'gallery' => Photo::query()->whereHas('album', fn ($q) => $q->published())->doesntExist(),
        ]));
    }
}
