<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VideoRequest;
use App\Models\Site;
use App\Models\Video;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VideoController extends Controller
{
    use HandlesContent;

    private const EXCLUDED = ['youtube', 'poster', 'remove_poster'];

    public function index(): View
    {
        $this->authorize('viewAny', Video::class);

        return view('admin.videos.index', [
            'videos' => Video::query()->with('site')->orderByDesc('is_featured')->orderBy('sort_order')->latest('id')->paginate(24),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Video::class);

        return view('admin.videos.form', ['video' => new Video(['status' => 'draft']), 'sites' => Site::query()->active()->get()]);
    }

    public function store(VideoRequest $request): RedirectResponse
    {
        $this->authorize('create', Video::class);
        $video = Video::create($this->withAllowedStatus($request->safe()->except(self::EXCLUDED), Video::class)
            + ['youtube_id' => $request->youtubeId(), 'author_id' => $request->user()->id]);
        $this->syncImage($request, $video, 'poster', 'poster_path', 'videos');
        $this->audit('content.created', "Ajout de la vidéo « {$video->title} »", $video, ['youtube_id' => $video->youtube_id]);

        return redirect()->route('admin.videos.edit', $video)->with('success', 'Vidéo ajoutée.');
    }

    public function edit(Video $video): View
    {
        $this->authorize('update', $video);

        return view('admin.videos.form', ['video' => $video, 'sites' => Site::query()->active()->get()]);
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        $this->authorize('update', $video);
        $video->update($this->withAllowedStatus($request->safe()->except(self::EXCLUDED), $video) + ['youtube_id' => $request->youtubeId()]);
        $changes = $this->changedFields($video);
        $this->syncImage($request, $video, 'poster', 'poster_path', 'videos');
        $this->audit('content.updated', "Modification de la vidéo « {$video->title} »", $video, ['fields' => $changes]);

        return redirect()->route('admin.videos.edit', $video)->with('success', 'Modifications enregistrées.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $this->authorize('delete', $video);
        app(\App\Services\MediaService::class)->deleteImage($video->poster_path, $video);
        $video->delete();
        $this->audit('content.deleted', "Suppression de la vidéo « {$video->title} »", $video);

        return redirect()->route('admin.videos.index')->with('success', 'Vidéo supprimée.');
    }
}
