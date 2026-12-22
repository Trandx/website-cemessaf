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
use InvalidArgumentException;

/**
 * Paramètres › Personnalisation du site : logos, couleurs, typographie et
 * apparence. Flux : brouillon → aperçu (en direct et en navigation) → publication.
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
        foreach (array_keys(ThemeService::COLORS) as $key) {
            $rules[$key] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        }
        $rules += [
            'font_body' => ['required', Rule::in(array_keys(ThemeService::FONTS))],
            'font_heading' => ['required', Rule::in(array_keys(ThemeService::FONTS))],
            'radius' => ['required', Rule::in(array_keys(ThemeService::RADII))],
            'button_style' => ['required', Rule::in(array_keys(ThemeService::BUTTON_STYLES))],
            'card_style' => ['required', Rule::in(array_keys(ThemeService::CARD_STYLES))],
            'density' => ['required', Rule::in(array_keys(ThemeService::DENSITIES))],
        ];
        $data = $request->validate($rules, ['regex' => 'Couleur invalide (format #RRGGBB).'], ThemeService::COLORS);

        $draft = $this->themes->draft();
        $draft->update(['tokens' => $this->themes->validate($data)]);
        $this->audit('theme.draft_saved', 'Enregistrement du brouillon de thème', $draft);

        if ($request->input('then') === 'publish') {
            return $this->publish();
        }

        return back()->with('success', 'Brouillon enregistré. Prévisualisez-le, puis publiez-le pour l’appliquer au site.');
    }

    public function logo(Request $request): RedirectResponse
    {
        $this->authorize('theme.manage');
        $data = $request->validate([
            'slot' => ['required', Rule::in(array_keys(ThemeService::LOGO_SLOTS))],
            'logo' => ['required', 'file', 'max:'.config('security.uploads.logo_max_kb'), 'mimes:svg,png,jpg,jpeg,webp'],
        ], [], ['logo' => 'logo']);

        try {
            $this->themes->storeLogo($this->themes->draft(), $data['slot'], $request->file('logo'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['logo' => $e->getMessage()]);
        }
        $this->audit('theme.logo_uploaded', 'Nouveau logo ('.ThemeService::LOGO_SLOTS[$data['slot']].') dans le brouillon', null);

        return back()->with('success', ThemeService::LOGO_SLOTS[$data['slot']].' ajouté au brouillon. Publiez pour l’afficher sur le site.');
    }

    public function removeLogo(string $slot): RedirectResponse
    {
        $this->authorize('theme.manage');
        $this->themes->removeLogo($this->themes->draft(), $slot);

        return back()->with('success', ThemeService::LOGO_SLOTS[$slot].' retiré du brouillon.');
    }

    public function publish(): RedirectResponse
    {
        $this->authorize('theme.manage');
        $theme = $this->themes->publish($this->themes->draft());
        request()->session()->forget('theme_preview');
        $this->audit('theme.published', 'Publication du thème du site', $theme);

        return redirect()->route('admin.customization.edit')->with('success', 'Thème publié : le site public utilise désormais ces couleurs et logos.');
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

        return response()->json(['vars' => $this->themes->cssVariables($tokens), 'warnings' => $this->themes->contrastWarnings($tokens)]);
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

        return ! $published || $this->themes->tokens($draft) != $this->themes->tokens($published) || ($draft->logos ?? []) != ($published->logos ?? []);
    }
}
