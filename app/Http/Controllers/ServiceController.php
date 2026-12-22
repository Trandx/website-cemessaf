<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Support\Media;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Services médicaux (kind = service) et activités / réalisations (kind = activity).
 */
class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $kind = $request->route('kind');
        $meta = Service::KINDS[$kind];

        return view('public.services.index', [
            'kind' => $kind,
            'meta' => $meta,
            'items' => Service::query()->published()->ofKind($kind)->with('sites')->orderBy('sort_order')->orderBy('title')->get(),
            'seo' => Seo::make($meta['label'], $kind === 'service'
                ? 'Les spécialités du CEMESSAF : ophtalmologie et soins bucco-dentaires, à Yaoundé et à Douala.'
                : 'Activités et réalisations du CEMESSAF.'),
        ]);
    }

    public function show(Request $request, Service $service): View
    {
        $kind = $request->route('kind');
        abort_unless($service->isPublished() && $service->kind === $kind, 404);

        return view('public.services.show', [
            'kind' => $kind,
            'meta' => Service::KINDS[$kind],
            'item' => $service->load('sites', 'documents'),
            'others' => Service::query()->published()->ofKind($kind)->whereKeyNot($service->id)->orderBy('sort_order')->limit(3)->get(),
            'seo' => Seo::make($service->seo_title ?: $service->title, $service->seo_description ?: $service->summary, Media::url($service->cover_path, 'lg'), jsonLd: [[
                '@type' => $kind === 'service' ? 'MedicalProcedure' : 'CreativeWork',
                'name' => $service->title,
                'description' => $service->summary,
                'url' => $service->publicUrl(),
            ]]),
        ]);
    }
}
