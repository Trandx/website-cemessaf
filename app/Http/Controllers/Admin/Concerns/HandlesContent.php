<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Enums\ContentStatus;
use App\Models\Document;
use App\Services\AuditLogger;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Logique partagée par les contrôleurs de contenu du back-office :
 * statut de publication, images, documents joints et journal d'audit.
 */
trait HandlesContent
{
    /**
     * Un utilisateur sans droit de publication ne peut enregistrer qu'un brouillon.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function withAllowedStatus(array $data, Model|string $model): array
    {
        if (array_key_exists('status', $data) && ! Gate::allows('publish', $model)) {
            $data['status'] = ContentStatus::Draft->value;
        }

        return $data;
    }

    protected function syncImage(Request $request, Model $model, string $input, string $column, string $folder): void
    {
        $media = app(MediaService::class);
        $old = $model->getAttribute($column);

        if ($request->hasFile($input)) {
            $model->setAttribute($column, $media->storeImage($request->file($input), $folder)['path']);
            $model->save();
            $media->deleteImage($old);
        } elseif ($request->boolean('remove_'.$input) && $old) {
            $model->setAttribute($column, null);
            $model->save();
            $media->deleteImage($old);
        }
    }

    protected function storeDocuments(Request $request, Model $model): void
    {
        $media = app(MediaService::class);
        foreach ($request->file('documents', []) as $i => $file) {
            $stored = $media->storeDocument($file);
            $title = $request->input("document_titles.$i") ?: pathinfo($stored['original_name'], PATHINFO_FILENAME);
            $model->documents()->create($stored + ['title' => $title]);
        }
    }

    /**
     * Galerie et vidéos : ajout d'images, de vidéos (fichiers ou liens YouTube),
     * mise à jour des légendes et suppression.
     */
    /** Profils de contact propres au contenu (champ présent uniquement pour les utilisateurs autorisés). */
    protected function syncContactProfiles(Request $request, Model $model): void
    {
        if ($request->has('contact_profiles') && method_exists($model, 'contactProfiles')) {
            $model->contactProfiles()->sync(array_filter(array_map('intval', (array) $request->input('contact_profiles', []))));
        }
    }

    protected function syncMediaItems(Request $request, Model $model): void
    {
        $media = app(MediaService::class);
        $items = $model->mediaItems()->get()->keyBy('id');

        foreach ((array) $request->input('remove_media', []) as $id) {
            if ($item = $items->pull((int) $id)) {
                $item->isImage() ? $media->deleteImage($item->path) : $media->deletePublicFile($item->path);
                $item->delete();
            }
        }
        foreach ($items as $id => $item) {
            $caption = $request->input("media_caption.$id");
            $alt = $request->input("media_alt.$id");
            if ($caption !== null || $alt !== null) {
                $item->update(['caption' => $caption, 'alt' => $alt]);
            }
        }

        $order = (int) $model->mediaItems()->max('sort_order');
        foreach ($request->file('gallery', []) as $file) {
            $stored = $media->storeImage($file, 'gallery');
            $model->mediaItems()->create(['collection' => 'gallery', 'kind' => 'image', 'path' => $stored['path'], 'width' => $stored['width'], 'height' => $stored['height'], 'sort_order' => ++$order]);
        }
        foreach ($request->file('video_files', []) as $file) {
            $stored = $media->storeVideo($file);
            $model->mediaItems()->create(['collection' => 'videos', 'kind' => 'video', 'sort_order' => ++$order] + $stored);
        }
        $existing = $model->mediaItems()->whereNotNull('youtube_id')->pluck('youtube_id')->all();
        foreach (preg_split('/\R/', (string) $request->input('video_urls')) as $line) {
            $id = \App\Support\YouTube::extractId($line);
            if ($id && ! in_array($id, $existing, true)) {
                $model->mediaItems()->create(['collection' => 'videos', 'kind' => 'youtube', 'youtube_id' => $id, 'sort_order' => ++$order]);
                $existing[] = $id;
            }
        }
    }

    protected function deleteMediaItems(Model $model): void
    {
        $media = app(MediaService::class);
        $model->mediaItems()->get()->each(function ($item) use ($media) {
            $item->isImage() ? $media->deleteImage($item->path) : $media->deletePublicFile($item->path);
            $item->delete();
        });
    }

    protected function deleteDocuments(Model $model): void
    {
        $media = app(MediaService::class);
        $model->documents->each(function (Document $doc) use ($media) {
            $media->deleteDocument($doc->path);
            $doc->delete();
        });
    }

    /** @param array<string, mixed> $properties */
    protected function audit(string $action, string $description, ?Model $model = null, array $properties = []): void
    {
        app(AuditLogger::class)->log($action, $description, $model, $properties);
    }

    /** @return list<string> Attributs modifiés (sans les valeurs, pour ne pas journaliser de contenu). */
    protected function changedFields(Model $model): array
    {
        return array_values(array_diff(array_keys($model->getChanges()), ['updated_at']));
    }
}
