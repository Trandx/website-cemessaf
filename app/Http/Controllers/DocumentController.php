<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement public d'un document joint.
 * Le fichier est stocké hors de la racine web ; il n'est servi que si le
 * contenu auquel il est rattaché est publié.
 */
class DocumentController extends Controller
{
    public function __invoke(Document $document): StreamedResponse
    {
        $parent = $document->documentable;
        abort_unless($parent && method_exists($parent, 'isPublished') && $parent->isPublished(), 404);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
