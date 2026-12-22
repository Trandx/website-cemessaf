<?php

namespace App\Http\Controllers;

use App\Support\Settings;

use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Site;
use App\Models\Video;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $urls = collect([
                [route('home'), null, '1.0'],
                [route('institution.index'), null, '0.8'],
                [route('sites.index'), null, '0.9'],
                [route('services.index'), null, '0.9'],
                [route('activities.index'), null, '0.6'],
                [route('news.index'), null, '0.7'],
                [route('events.index'), null, '0.6'],
                [route('gallery.index'), null, '0.5'],
                [route('videos.index'), null, '0.5'],
                [route('contact'), null, '0.8'],
            ]);

            Page::query()->published()->get()->each(fn (Page $p) => $urls->push([
                $p->section === 'institution' ? route('institution.show', $p) : route('information.show', $p), $p->updated_at, '0.6',
            ]));
            Site::query()->active()->get()->each(fn (Site $s) => $urls->push([route('sites.show', $s), $s->updated_at, '0.9']));
            Service::query()->published()->get()->each(fn (Service $s) => $urls->push([$s->publicUrl(), $s->updated_at, '0.8']));
            Post::query()->published()->get()->each(fn (Post $p) => $urls->push([$p->publicUrl(), $p->updated_at, '0.6']));
            Album::query()->published()->get()->each(fn (Album $a) => $urls->push([route('gallery.show', $a), $a->updated_at, '0.4']));
            Video::query()->visible()->get()->each(fn (Video $v) => $urls->push([route('videos.show', $v), $v->updated_at, '0.4']));

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = app()->isProduction() && Settings::bool('seo_indexing')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /documents/', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /']; // pré-production : ne pas indexer

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
