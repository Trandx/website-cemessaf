<?php

namespace App\Http\Controllers\Admin\Site;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Services\IdentityService;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Site web › Identité visuelle : nom de l'organisation, slogan, logos, favicon,
 * image de partage et ressources institutionnelles. Appliquée dès l'enregistrement
 * (le thème, lui, suit un cycle brouillon → aperçu → publication).
 */
class IdentityController extends Controller
{
    use HandlesContent;

    public function __construct(private IdentityService $identity) {}

    public function edit(): View
    {
        $this->authorize('theme.manage');

        return view('admin.site.identity', [
            'identity' => $this->identity,
            'settings' => Settings::all(),
            'resources' => $this->identity->resources(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('theme.manage');
        $data = $request->validate([
            'site_full_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'brand_resources' => ['nullable', 'array', 'max:20'],
            'brand_resources.*' => ['integer', Rule::exists('media_files', 'id')],
        ], [], ['site_full_name' => 'nom de l’organisation', 'tagline' => 'slogan']);

        Settings::put([
            'site_full_name' => $data['site_full_name'],
            'tagline' => $data['tagline'] ?? null,
            'brand_resources' => json_encode(array_values(array_unique(array_map('intval', $data['brand_resources'] ?? [])))),
        ]);
        $this->audit('identity.updated', 'Identité visuelle : nom, slogan et ressources', null);

        return back()->with('success', 'Identité visuelle enregistrée.');
    }

    public function upload(Request $request): RedirectResponse
    {
        $this->authorize('theme.manage');
        $slots = IdentityService::LOGO_SLOTS + IdentityService::IMAGE_SLOTS;
        $data = $request->validate([
            'slot' => ['required', Rule::in(array_keys($slots))],
            'file' => ['required', 'file', 'max:'.config('security.uploads.logo_max_kb'), 'mimes:svg,png,jpg,jpeg,webp'],
        ], [], ['file' => 'fichier']);

        try {
            $this->identity->store($data['slot'], $request->file('file'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        $this->audit('identity.logo_uploaded', 'Identité visuelle : '.$slots[$data['slot']].' remplacé', null);

        return back()->with('success', $slots[$data['slot']].' enregistré : il est affiché sur le site.');
    }

    public function remove(string $slot): RedirectResponse
    {
        $this->authorize('theme.manage');
        $slots = IdentityService::LOGO_SLOTS + IdentityService::IMAGE_SLOTS;
        abort_unless(isset($slots[$slot]), 404);
        $this->identity->remove($slot);
        $this->audit('identity.logo_removed', 'Identité visuelle : '.$slots[$slot].' retiré', null);

        return back()->with('success', $slots[$slot].' retiré.');
    }

    /** Ressources institutionnelles choisies dans la médiathèque (identifiants). */
    public function resourceOptions(): \Illuminate\Http\JsonResponse
    {
        $this->authorize('theme.manage');

        return response()->json(MediaFile::query()->latest('id')->limit(200)->get(['id', 'name', 'kind', 'mime_type']));
    }
}
