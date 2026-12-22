<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Adresse stable d'un média de la médiathèque : /fichiers/{chemin}?taille=md.
 * Utilisée dans les textes Markdown : elle reste valable si le disque change
 * (migration vers RustFS) ou si les URL du stockage sont signées et expirent.
 * Seuls les fichiers indexés (publics) sont servis ; les documents privés ne le sont jamais.
 */
class FileController extends Controller
{
    public function __invoke(Request $request, string $path): RedirectResponse
    {
        $file = MediaFile::query()->where('path', $path)->whereIn('kind', ['image', 'video', 'file'])
            ->orderByRaw('CASE WHEN disk = ? THEN 0 ELSE 1 END', [Media::diskName()])->first();
        abort_unless($file, 404);

        $size = in_array($request->query('taille'), ['sm', 'md', 'lg'], true) ? $request->query('taille') : 'lg';
        $url = $file->url($size);
        abort_unless($url, 404);

        return redirect()->away($url, 302)->setCache(['private' => true, 'max_age' => 300]);
    }
}
