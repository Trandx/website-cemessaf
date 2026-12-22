<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Support\Media;
use App\Support\Seo;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        return view('public.gallery.index', [
            'albums' => Album::query()->published()->withCount('photos')->with('cover', 'site')
                ->has('photos')->orderBy('sort_order')->latest('event_date')->get(),
            'seo' => Seo::make('Galerie', 'Photographies et visuels du CEMESSAF, classés par thème et par événement.'),
        ]);
    }

    public function show(Album $album): View
    {
        abort_unless($album->isPublished(), 404);
        $album->load('photos', 'site');
        $album->photos->each->setRelation('album', $album);

        return view('public.gallery.show', [
            'album' => $album,
            'others' => Album::query()->published()->whereKeyNot($album->id)->has('photos')->with('cover')->orderBy('sort_order')->limit(3)->get(),
            'seo' => Seo::make($album->title.' | Galerie', $album->description, Media::url($album->photos->first()?->path, 'lg'), jsonLd: [[
                '@type' => 'ImageGallery',
                'name' => $album->title,
                'description' => $album->description,
                'image' => $album->photos->take(10)->map(fn ($p) => Media::url($p->path, 'lg'))->all(),
            ]]),
        ]);
    }
}
