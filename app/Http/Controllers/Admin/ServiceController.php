<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Services (kind = service) et activités (kind = activity). */
class ServiceController extends Controller
{
    use HandlesContent;

    private const EXCLUDED = ['cover', 'remove_cover', 'documents', 'document_titles', 'sites', 'gallery', 'video_files', 'video_urls', 'media_caption', 'media_alt', 'remove_media'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Service::class);
        $kind = $request->query('kind') === 'activity' ? 'activity' : 'service';

        return view('admin.services.index', [
            'kind' => $kind,
            'items' => Service::query()->ofKind($kind)->with('sites')->orderBy('sort_order')->orderBy('title')->paginate(\App\Support\Settings::perPage())->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Service::class);
        $kind = $request->query('kind') === 'activity' ? 'activity' : 'service';

        return view('admin.services.form', ['item' => new Service(['kind' => $kind, 'status' => 'draft']), 'sites' => Site::query()->active()->get()]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $this->authorize('create', Service::class);
        $item = Service::create($this->withAllowedStatus($request->safe()->except(self::EXCLUDED), Service::class) + ['author_id' => $request->user()->id]);
        $item->sites()->sync($request->input('sites', []));
        $this->syncImage($request, $item, 'cover', 'cover_path', 'services');
        $this->storeDocuments($request, $item);
        $this->syncContactProfiles($request, $item);
        $this->audit('content.created', 'Création : '.Service::KINDS[$item->kind]['singular']." « {$item->title} »", $item);

        return redirect()->route('admin.services.edit', $item)->with('success', Service::KINDS[$item->kind]['singular'].' créé(e).');
    }

    public function edit(Service $service): View
    {
        $this->authorize('update', $service);

        return view('admin.services.form', ['item' => $service->load('documents', 'sites'), 'sites' => Site::query()->active()->get()]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $this->authorize('update', $service);
        $service->update($this->withAllowedStatus($request->safe()->except(self::EXCLUDED), $service));
        $changes = $this->changedFields($service);
        $service->sites()->sync($request->input('sites', []));
        $this->syncImage($request, $service, 'cover', 'cover_path', 'services');
        $this->storeDocuments($request, $service);
        $this->syncContactProfiles($request, $service);
        $this->audit('content.updated', "Modification de « {$service->title} »", $service, ['fields' => $changes]);

        return redirect()->route('admin.services.edit', $service)->with('success', 'Modifications enregistrées.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->authorize('delete', $service);
        $this->deleteDocuments($service);
        app(\App\Services\MediaService::class)->deleteImage($service->cover_path, $service);
        $service->delete();
        $this->audit('content.deleted', "Suppression de « {$service->title} »", $service);

        return redirect()->route('admin.services.index', ['kind' => $service->kind])->with('success', 'Élément supprimé.');
    }
}
