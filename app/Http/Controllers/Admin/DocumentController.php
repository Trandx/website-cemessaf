<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;

class DocumentController extends Controller
{
    use HandlesContent;

    /** Consultation d'un document privé (même si le contenu n'est pas publié). */
    public function show(Document $document, \App\Services\Storage\StorageManager $storage): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorize('view', $document->documentable);

        return $storage->deliver($document->disk ?: 'local', $document->path, $document->original_name, $document->mime_type);
    }

    public function destroy(Document $document, MediaService $media): RedirectResponse
    {
        $this->authorize('update', $document->documentable);
        $media->deleteDocument($document->path, $document->disk);
        $document->delete();
        $this->audit('content.updated', "Suppression du document « {$document->title} »", $document->documentable);

        return back()->with('success', 'Document supprimé.');
    }
}
