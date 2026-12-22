<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Support\Media;
use App\Support\Seo;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function index(): View
    {
        $sites = Site::query()->active()->get();

        return view('public.sites.index', [
            'sites' => $sites,
            'seo' => Seo::make('Nos centres', 'Adresses, téléphones, horaires et plans d’accès des centres CEMESSAF de Yaoundé (Mvog-Ada) et de Douala (Bonamoussadi).', jsonLd: $sites->map(fn (Site $s) => Seo::clinic($s))->all()),
        ]);
    }

    public function show(Site $site): View
    {
        abort_unless($site->is_active, 404);

        return view('public.sites.show', [
            'site' => $site,
            'services' => $site->services()->published()->orderBy('sort_order')->get(),
            'news' => $site->posts()->published()->with('category', 'site')->latest('published_at')->limit(3)->get(),
            'videos' => $site->videos()->visible()->latest('published_at')->limit(2)->get(),
            'others' => Site::query()->active()->whereKeyNot($site->id)->get(),
            'seo' => Seo::make($site->seo_title ?: $site->name, $site->seo_description ?: $site->summary, Media::url($site->image_path, 'lg'), jsonLd: [Seo::clinic($site)]),
        ]);
    }
}
