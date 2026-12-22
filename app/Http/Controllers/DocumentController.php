<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\Storage\StorageManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * Téléchargement public d'un document joint.
 * Le fichier est dans l'espace privé (jamais accessible directement) ; il n'est remis
 * (flux ou URL signée temporaire) que si le contenu auquel il est rattaché est publié.
 */
class DocumentController extends Controller
{
    public function __invoke(Document $document, StorageManager $storage): Response
    {
        $parent = $document->documentable;
        abort_unless($parent && method_exists($parent, 'isPublished') && $parent->isPublished(), 404);

        return $storage->deliver($document->disk ?: 'local', $document->path, $document->original_name, $document->mime_type);
    }
}
