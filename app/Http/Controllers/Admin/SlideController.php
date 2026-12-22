<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SlideRequest;
use App\Models\Slide;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Éléments des carrousels administrables. */
class SlideController extends Controller
{
    use HandlesContent;

    public function index(): View
    {
        $this->authorize('viewAny', Slide::class);

        return view('admin.slides.index', [
            'groups' => Slide::query()->orderBy('placement')->orderBy('sort_order')->orderBy('id')->get()->groupBy('placement'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('manage-structure');

        return view('admin.slides.form', ['slide' => new Slide(['placement' => request('placement', 'home'), 'status' => 'draft'])]);
    }

    public function store(SlideRequest $request): RedirectResponse
    {
        $this->authorize('manage-structure');
        $slide = Slide::create($this->withAllowedStatus($request->safe()->except('image'), Slide::class));
        $this->syncImage($request, $slide, 'image', 'image_path', 'slides');
        $this->audit('content.created', "Ajout de l’élément de carrousel « {$slide->title} »", $slide);

        return redirect()->route('admin.slides.index')->with('success', 'Élément de carrousel ajouté.');
    }

    public function edit(Slide $slide): View
    {
        $this->authorize('update', $slide);

        return view('admin.slides.form', ['slide' => $slide]);
    }

    public function update(SlideRequest $request, Slide $slide): RedirectResponse
    {
        $this->authorize('update', $slide);
        $slide->update($this->withAllowedStatus($request->safe()->except('image'), $slide));
        $this->syncImage($request, $slide, 'image', 'image_path', 'slides');
        $this->audit('content.updated', "Modification de l’élément de carrousel « {$slide->title} »", $slide);

        return redirect()->route('admin.slides.index')->with('success', 'Élément de carrousel mis à jour.');
    }

    public function destroy(Slide $slide): RedirectResponse
    {
        $this->authorize('delete', $slide);
        app(\App\Services\MediaService::class)->deleteImage($slide->image_path, $slide);
        $slide->delete();
        $this->audit('content.deleted', "Suppression de l’élément de carrousel « {$slide->title} »", $slide);

        return redirect()->route('admin.slides.index')->with('success', 'Élément supprimé.');
    }
}
