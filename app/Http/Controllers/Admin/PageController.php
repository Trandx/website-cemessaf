<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContentRequest;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    use HandlesContent;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Page::class);

        return view('admin.pages.index', [
            'pages' => Page::query()->with('author')
                ->when($request->filled('q'), fn ($q) => $q->whereLike('title', '%'.$request->string('q').'%'))
                ->when($request->query('statut') === 'archived', fn ($q) => $q->where('status', 'archived'), fn ($q) => $q->notArchived())
                ->orderBy('section')->orderBy('sort_order')->paginate(\App\Support\Settings::perPage())->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Page::class);

        return view('admin.pages.form', ['page' => new Page(['section' => 'institution', 'status' => 'draft'])]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $this->authorize('create', Page::class);
        $page = Page::create($this->withAllowedStatus($request->safe()->except(ContentRequest::nonModelFields()), Page::class) + ['author_id' => $request->user()->id]);
        $this->syncImage($request, $page, 'cover', 'cover_path', 'pages');
        $this->storeDocuments($request, $page);
        $this->syncContactProfiles($request, $page);
        $this->syncMediaItems($request, $page);
        $this->audit('content.created', "Création de la page « {$page->title} »", $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page créée.');
    }

    public function edit(Page $page): View
    {
        $this->authorize('update', $page);

        return view('admin.pages.form', ['page' => $page->load('documents', 'mediaItems')]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $this->authorize('update', $page);
        $page->update($this->withAllowedStatus($request->safe()->except(ContentRequest::nonModelFields()), $page));
        $changes = $this->changedFields($page);
        $this->syncImage($request, $page, 'cover', 'cover_path', 'pages');
        $this->storeDocuments($request, $page);
        $this->syncContactProfiles($request, $page);
        $this->syncMediaItems($request, $page);
        $this->audit('content.updated', "Modification de la page « {$page->title} »", $page, ['fields' => $changes]);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Modifications enregistrées.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $this->authorize('delete', $page);
        $this->deleteDocuments($page);
        $this->deleteMediaItems($page);
        app(\App\Services\MediaService::class)->deleteImage($page->cover_path, $page);
        $page->delete();
        $this->audit('content.deleted', "Suppression de la page « {$page->title} »", $page);

        return redirect()->route('admin.pages.index')->with('success', 'Page supprimée.');
    }
}
