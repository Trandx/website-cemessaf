<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Site;
use App\Models\Slide;
use App\Support\Media;
use App\Support\Seo;
use Illuminate\View\View;

class InstitutionController extends Controller
{
    public function index(): View
    {
        $pages = Page::query()->published()->where('section', 'institution')->orderBy('sort_order')->get();

        return view('public.institution.index', [
            'presentation' => $pages->firstWhere('slug', 'presentation'),
            'pages' => $pages->where('slug', '!=', 'presentation'),
            'sites' => Site::query()->active()->get(),
            'slides' => Slide::query()->live('about')->get(),
            'seo' => Seo::make('Le CEMESSAF', 'Présentation du Centre Médical Spécialisé Sans Frontières : missions, organisation et implantations à Yaoundé et à Douala.'),
        ]);
    }

    public function show(Page $page): View
    {
        abort_unless($page->isPublished() && $page->section === 'institution', 404);

        return view('public.institution.show', [
            'page' => $page->load('documents', 'mediaItems'),
            'siblings' => Page::query()->published()->where('section', 'institution')->orderBy('sort_order')->get(['id', 'title', 'slug', 'icon']),
            'seo' => Seo::make($page->seo_title ?: $page->title, $page->seo_description ?: $page->excerpt, Media::url($page->cover_path, 'lg')),
        ]);
    }

    public function information(Page $page): View
    {
        abort_unless($page->isPublished() && $page->section === 'information', 404);

        return view('public.institution.information', [
            'page' => $page,
            'seo' => Seo::make($page->seo_title ?: $page->title, $page->seo_description ?: $page->excerpt),
        ]);
    }
}
