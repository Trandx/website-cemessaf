<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContentRequest;
use App\Models\Album;
use App\Models\Photo;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PhotoController extends Controller
{
    use HandlesContent;

    /** Téléversement de plusieurs photos dans un album. */
    public function store(Request $request, Album $album, MediaService $media): RedirectResponse
    {
        $this->authorize('update', $album);
        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:30'],
            'photos.*' => ContentRequest::imageRules(true),
        ], [], ['photos' => 'photos', 'photos.*' => 'photo']);

        $order = (int) $album->photos()->max('sort_order');
        foreach ($request->file('photos') as $file) {
            $stored = $media->storeImage($file, 'gallery');
            $album->photos()->create([
                'path' => $stored['path'], 'width' => $stored['width'], 'height' => $stored['height'],
                'sort_order' => ++$order, 'alt' => null,
            ]);
        }
        $count = count($request->file('photos'));
        $this->audit('content.updated', "Ajout de {$count} photo(s) à l’album « {$album->title} »", $album);

        return back()->with('success', "{$count} photo(s) ajoutée(s). Pensez à renseigner les légendes.");
    }

    public function update(Request $request, Photo $photo): RedirectResponse
    {
        $this->authorize('update', $photo->album);
        $photo->update($request->validate([
            'caption' => ['nullable', 'string', 'max:500'],
            'alt' => ['nullable', 'string', 'max:180'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], ['caption' => 'légende', 'alt' => 'texte alternatif']));

        return back()->with('success', 'Photo mise à jour.');
    }

    /** Définit la photo de couverture : elle passe en tête de l'album. */
    public function cover(Photo $photo): RedirectResponse
    {
        $this->authorize('update', $photo->album);
        $album = $photo->album;
        $album->photos()->update(['is_cover' => false]);
        $album->photos()->whereKeyNot($photo->id)->increment('sort_order');
        $photo->update(['is_cover' => true, 'sort_order' => 0]);

        return back()->with('success', 'Photo de couverture définie.');
    }

    public function destroy(Photo $photo, MediaService $media): RedirectResponse
    {
        $this->authorize('update', $photo->album);
        $media->deleteImage($photo->path, $photo);
        $photo->delete();
        $this->audit('content.deleted', 'Suppression d’une photo de l’album « '.$photo->album->title.' »', $photo->album);

        return back()->with('success', 'Photo supprimée.');
    }
}
