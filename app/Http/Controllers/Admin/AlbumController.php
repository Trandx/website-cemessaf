<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AlbumRequest;
use App\Models\Album;
use App\Models\Site;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Albums de la galerie (catégories / événements). Les photos sont gérées par PhotoController. */
class AlbumController extends Controller
{
    use HandlesContent;

    public function index(): View
    {
        $this->authorize('viewAny', Album::class);

        return view('admin.albums.index', ['albums' => Album::query()->withCount('photos')->with('cover', 'site')->orderBy('sort_order')->latest('id')->paginate(24)]);
    }

    public function create(): View
    {
        $this->authorize('create', Album::class);

        return view('admin.albums.form', ['album' => new Album(['status' => 'draft']), 'sites' => Site::query()->active()->get()]);
    }

    public function store(AlbumRequest $request): RedirectResponse
    {
        $this->authorize('create', Album::class);
        $album = Album::create($this->withAllowedStatus($request->validated(), Album::class) + ['author_id' => $request->user()->id]);
        $this->audit('content.created', "Création de l’album « {$album->title} »", $album);

        return redirect()->route('admin.albums.edit', $album)->with('success', 'Album créé. Ajoutez maintenant des photos.');
    }

    public function edit(Album $album): View
    {
        $this->authorize('update', $album);

        return view('admin.albums.form', ['album' => $album->load('photos'), 'sites' => Site::query()->active()->get()]);
    }

    public function update(AlbumRequest $request, Album $album): RedirectResponse
    {
        $this->authorize('update', $album);
        $album->update($this->withAllowedStatus($request->validated(), $album));
        $this->audit('content.updated', "Modification de l’album « {$album->title} »", $album, ['fields' => $this->changedFields($album)]);

        return redirect()->route('admin.albums.edit', $album)->with('success', 'Album mis à jour.');
    }

    public function destroy(Album $album, MediaService $media): RedirectResponse
    {
        $this->authorize('delete', $album);
        $album->photos->each(fn ($p) => $media->deleteImage($p->path, $p));
        $album->delete();
        $this->audit('content.deleted', "Suppression de l’album « {$album->title} »", $album);

        return redirect()->route('admin.albums.index')->with('success', 'Album et photos supprimés.');
    }
}
