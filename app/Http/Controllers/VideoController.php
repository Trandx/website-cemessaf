<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Support\Seo;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function index(): View
    {
        $videos = Video::query()->visible()->with('site')->orderByDesc('is_featured')->orderBy('sort_order')->latest('published_at')->get();

        return view('public.videos.index', [
            'featured' => $videos->first(),
            'videos' => $videos->skip(1)->values(),
            'recent' => $videos->sortByDesc(fn (Video $v) => $v->displayDate())->take(3)->values(),
            'seo' => Seo::make('Vidéos', 'Les vidéos du CEMESSAF : présentation des centres de Yaoundé et de Douala, ophtalmologie et soins bucco-dentaires.'),
        ]);
    }

    public function show(Video $video): View
    {
        abort_unless($video->isPublished() && $video->youtube_id, 404);
        $playlist = Video::query()->visible()->orderByDesc('is_featured')->orderBy('sort_order')->latest('published_at')->get();
        $position = $playlist->search(fn (Video $v) => $v->is($video));

        return view('public.videos.show', [
            'video' => $video->load('site'),
            'playlist' => $playlist,
            'previous' => $position > 0 ? $playlist[$position - 1] : null,
            'next' => $playlist[$position + 1] ?? null,
            'seo' => Seo::make($video->title.' | Vidéos', $video->description, $video->thumbnailUrl('hqdefault'), 'video.other', [array_filter([
                '@type' => 'VideoObject',
                'name' => $video->title,
                'description' => $video->description ?: $video->title,
                'thumbnailUrl' => $video->thumbnailUrl('hqdefault'),
                'uploadDate' => ($video->recorded_at ?? $video->published_at)?->toIso8601String(),
                'embedUrl' => $video->embedUrl(false),
                'contentUrl' => $video->watchUrl(),
            ])]),
        ]);
    }
}
