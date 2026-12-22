<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\Theme;
use App\Services\ThemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Site web › Apparence : thème du site (palette, modes clair/sombre, typographie,
 * composants). Les logos et l'identité sont dans Site web › Identité visuelle. Flux : brouillon → aperçu (en direct et en navigation) → publication.
 * Versions précédentes conservées et restaurables ; retour au thème par défaut.
 */
class CustomizationController extends Controller
{
    use HandlesContent;

    public function __construct(private ThemeService $themes) {}

    public function edit(): View
    {
        $this->authorize('theme.manage');
        $draft = $this->themes->draft();
        $tokens = $this->themes->tokens($draft);

        return view('admin.customization.edit', [
            'draft' => $draft,
            'tokens' => $tokens,
            'published' => $this->themes->published(),
            'versions' => Theme::query()->where('status', 'archived')->with('author')->latest('published_at')->limit(10)->get(),
            'warnings' => $this->themes->contrastWarnings($tokens),
            'hasChanges' => $this->hasChanges($draft),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('theme.manage');
        $rules = [];
        foreach (array_keys(ThemeService::COLORS + ThemeService::DARK_COLORS) as $key) {
            $rules[$key] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        }
        $rules += [
            'color_scheme' => ['required', Rule::in(array_keys(ThemeService::SCHEMES))],
            'font_body' => ['required', Rule::in(array_keys(ThemeService::FONTS))],
            'font_heading' => ['required', Rule::in(array_keys(ThemeService::FONTS))],
            'radius' => ['required', Rule::in(array_keys(ThemeService::RADII))],
            'button_style' => ['required', Rule::in(array_keys(ThemeService::BUTTON_STYLES))],
            'card_style' => ['required', Rule::in(array_keys(ThemeService::CARD_STYLES))],
            'density' => ['required', Rule::in(array_keys(ThemeService::DENSITIES))],
        ];
        $data = $request->validate($rules, ['regex' => 'Couleur invalide (format #RRGGBB).'], ThemeService::COLORS + array_map(fn ($l) => $l.' (mode sombre)', ThemeService::DARK_COLORS));

        $draft = $this->themes->draft();
        $draft->update(['tokens' => $this->themes->validate($data)]);
        $this->audit('theme.draft_saved', 'Enregistrement du brouillon de thème', $draft);

        if ($request->input('then') === 'publish') {
            return $this->publish();
        }

        return back()->with('success', 'Brouillon enregistré. Prévisualisez-le, puis publiez-le pour l’appliquer au site.');
    }

    public function publish(): RedirectResponse
    {
        $this->authorize('theme.manage');
        $theme = $this->themes->publish($this->themes->draft());
        request()->session()->forget('theme_preview');
        $this->audit('theme.published', 'Publication du thème du site', $theme);

        return redirect()->route('admin.customization.edit')->with('success', 'Thème publié : le site public utilise désormais ces couleurs et ce style.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->authorize('theme.manage');
        $draft = $this->themes->restoreInto($this->themes->draft(), null);
        $this->audit('theme.reset', 'Restauration du thème par défaut', $draft);

        if ($request->boolean('publish')) {
            return $this->publish();
        }

        return back()->with('success', 'Valeurs par défaut chargées dans le brouillon.');
    }

    public function restore(Theme $theme): RedirectResponse
    {
        $this->authorize('theme.manage');
        abort_unless($theme->status === 'archived', 404);
        $this->themes->restoreInto($this->themes->draft(), $theme);
        $this->audit('theme.version_restored', 'Restauration d’une version du '.$theme->published_at?->format('d/m/Y H:i').' dans le brouillon', $theme);

        return back()->with('success', 'Version du '.$theme->published_at?->translatedFormat('j F Y à H\hi').' chargée dans le brouillon.');
    }

    /** Variables CSS calculées pour l'aperçu en direct (aucune écriture). */
    public function variables(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->authorize('theme.manage');
        $tokens = $this->themes->validate((array) $request->input('tokens', []));

        return response()->json([
            'vars' => $this->themes->cssVariables($tokens),
            'dark' => $this->themes->darkVariables($tokens),
            'scheme' => $tokens['color_scheme'] ?? 'light',
            'warnings' => $this->themes->contrastWarnings($tokens),
        ]);
    }

    /** Active l'aperçu du brouillon sur le site public (session de l'administrateur). */
    public function preview(Request $request): RedirectResponse
    {
        $this->authorize('theme.manage');
        $request->session()->put('theme_preview', true);

        return redirect()->to(route('home').($request->boolean('frame') ? '?cadre=1' : ''));
    }

    private function hasChanges(Theme $draft): bool
    {
        $published = $this->themes->published();

        return ! $published || $this->themes->tokens($draft) != $this->themes->tokens($published);
    }
}
