<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    use HandlesContent;

    /** Consultation d'un document privé (même si le contenu n'est pas publié). */
    public function show(Document $document): StreamedResponse
    {
        $this->authorize('view', $document->documentable);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function destroy(Document $document, MediaService $media): RedirectResponse
    {
        $this->authorize('update', $document->documentable);
        $media->deleteDocument($document->path);
        $document->delete();
        $this->audit('content.updated', "Suppression du document « {$document->title} »", $document->documentable);

        return back()->with('success', 'Document supprimé.');
    }
}
