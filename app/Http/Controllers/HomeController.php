<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\HomeSection;
use App\Models\Page;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Service;
use App\Models\Site;
use App\Models\Slide;
use App\Models\Video;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Page d'accueil composée des sections choisies et ordonnées dans le CMS
 * (Contenus › Page d'accueil). Seules les données des sections visibles sont chargées.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        $sites = Site::query()->active()->get();
        $sections = HomeSection::query()->where('is_visible', true)->ordered()->get();

        return view('public.home', [
            'sections' => $sections->map(fn (HomeSection $s) => ['section' => $s, 'data' => $this->data($s, $sites)])
                ->reject(fn ($item) => $item['data'] === null)->values(),
            'hasHero' => $sections->contains('type', 'hero'),
            'sites' => $sites,
            'seo' => Seo::make(jsonLd: $sites->map(fn (Site $s) => Seo::clinic($s))->all()),
        ]);
    }

    /** Données d'une section ; null si elle n'a rien à afficher (la section est alors omise). */
    private function data(HomeSection $section, Collection $sites): ?array
    {
        $limit = $section->limit();

        $data = match ($section->type) {
            'hero', 'appointment' => ['sites' => $sites],
            'sites' => $sites->isEmpty() ? null : ['sites' => $sites],
            'slides' => $this->nonEmpty(['slides' => Slide::query()->live('home')->get()]),
            'specialties' => [
                'presentation' => Page::query()->published()->where('slug', 'presentation')->first(),
                'services' => Service::query()->published()->ofKind('service')->orderBy('sort_order')->limit($limit)->get(),
            ],
            'news' => $this->nonEmpty(['news' => Post::query()->published()->news()->with('category', 'site')->latest('published_at')->limit($limit)->get()]),
            'events' => $this->nonEmpty(['events' => Post::query()->published()->upcoming()->with('site')->orderBy('event_starts_at')->limit($limit)->get()]),
            'activities' => $this->nonEmpty(['activities' => Service::query()->published()->ofKind('activity')->orderBy('sort_order')->limit($limit)->get()]),
            'videos' => $this->nonEmpty(['videos' => Video::query()->visible()->orderByDesc('is_featured')->orderBy('sort_order')->latest('published_at')->limit($limit)->get()]),
            'gallery' => $this->nonEmpty([
                'photos' => Photo::query()->whereHas('album', fn ($q) => $q->published())->with('album')->latest('id')->limit($limit)->get(),
                'albumCount' => Album::query()->published()->count(),
            ]),
            'text' => filled($section->body) || filled($section->title) ? [] : null,
            default => null,
        };

        return $data;
    }

    /** Null si la première collection est vide. */
    private function nonEmpty(array $data): ?array
    {
        return reset($data)->isEmpty() ? null : $data;
    }
}
