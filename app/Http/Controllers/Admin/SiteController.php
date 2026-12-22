<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteRequest;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Implantations du CEMESSAF (Yaoundé, Douala…). */
class SiteController extends Controller
{
    use HandlesContent;

    private const EXCLUDED = ['image', 'remove_image', 'phones_text', 'emails_text', 'specialties_text', 'opening_hours_text'];

    public function index(): View
    {
        $this->authorize('viewAny', Site::class);

        return view('admin.sites.index', ['sites' => Site::query()->withCount(['services', 'posts', 'videos'])->orderBy('sort_order')->get()]);
    }

    public function create(): View
    {
        $this->authorize('manage-sites');

        return view('admin.sites.form', ['site' => new Site(['is_active' => true])]);
    }

    public function store(SiteRequest $request): RedirectResponse
    {
        $this->authorize('manage-sites');
        $site = Site::create($request->safe()->except(self::EXCLUDED) + ['is_active' => $request->boolean('is_active')]);
        $this->syncImage($request, $site, 'image', 'image_path', 'sites');
        $this->audit('site.created', "Création de l’implantation « {$site->name} »", $site);

        return redirect()->route('admin.sites.edit', $site)->with('success', 'Implantation créée.');
    }

    public function edit(Site $site): View
    {
        $this->authorize('update', $site);

        return view('admin.sites.form', ['site' => $site]);
    }

    public function update(SiteRequest $request, Site $site): RedirectResponse
    {
        $this->authorize('update', $site);
        $site->update($request->safe()->except(self::EXCLUDED) + ['is_active' => $request->boolean('is_active')]);
        $changes = $this->changedFields($site);
        $this->syncImage($request, $site, 'image', 'image_path', 'sites');
        $this->audit('site.updated', "Modification de l’implantation « {$site->name} »", $site, ['fields' => $changes]);

        return redirect()->route('admin.sites.edit', $site)->with('success', 'Implantation mise à jour.');
    }

    public function destroy(Site $site): RedirectResponse
    {
        $this->authorize('delete', $site);
        app(\App\Services\MediaService::class)->deleteImage($site->image_path, $site);
        $site->delete();
        $this->audit('site.deleted', "Suppression de l’implantation « {$site->name} »", $site);

        return redirect()->route('admin.sites.index')->with('success', 'Implantation supprimée.');
    }
}
