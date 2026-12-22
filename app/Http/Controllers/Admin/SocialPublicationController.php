<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\SocialIntegration;
use App\Models\SocialPublication;
use App\Services\Social\SocialDistributor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Historique des diffusions par plateforme, relance des échecs, partage assisté. */
class SocialPublicationController extends Controller
{
    use HandlesContent;

    public function index(Request $request): View
    {
        $this->authorize('social.publish');
        $status = array_key_exists((string) $request->query('statut'), SocialPublication::STATUSES) ? $request->query('statut') : null;

        return view('admin.social.history', [
            'publications' => SocialPublication::query()->with('post', 'integration', 'logs')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($request->filled('plateforme'), fn ($q) => $q->where('platform', $request->query('plateforme')))
                ->when($request->integer('evenement'), fn ($q, $id) => $q->where('post_id', $id))
                ->latest('updated_at')->latest('id')->paginate(\App\Support\Settings::perPage())->withQueryString(),
            'status' => $status,
            'counts' => SocialPublication::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'platforms' => SocialPublication::query()->distinct()->orderBy('platform')->pluck('platform'),
            'event' => $request->integer('evenement') ? Post::query()->find($request->integer('evenement')) : null,
        ]);
    }

    public function retry(SocialPublication $publication, SocialDistributor $social): RedirectResponse
    {
        $this->authorize('social.publish');
        abort_unless($publication->canRetry(), 422, 'Cette diffusion ne peut pas être relancée.');
        $social->retry($publication);
        $this->audit('social.retry', "Relance de la diffusion de « {$publication->post->title} » sur {$publication->integration_name}", $publication->post);

        return back()->with('success', $publication->post->isPublished() ? 'Diffusion relancée.' : 'Diffusion remise en attente : elle partira à la publication de l’événement.');
    }

    public function cancel(SocialPublication $publication, SocialDistributor $social): RedirectResponse
    {
        $this->authorize('social.publish');
        abort_unless($publication->canCancel(), 422);
        $social->cancel($publication);
        $this->audit('social.cancel', "Annulation de la diffusion sur {$publication->integration_name}", $publication->post);

        return back()->with('success', 'Diffusion annulée.');
    }

    public function shared(Request $request, SocialPublication $publication, SocialDistributor $social): RedirectResponse
    {
        $this->authorize('social.publish');
        abort_unless($publication->needsManualShare(), 422);
        $data = $request->validate(['external_url' => ['nullable', 'url:https', 'max:500']], [], ['external_url' => 'lien de la publication']);
        $social->markShared($publication, $data['external_url'] ?? null);

        return back()->with('success', 'Diffusion marquée comme publiée.');
    }

    /** Aperçu du texte adapté par plateforme (éditeur d'événement). */
    public function preview(Request $request, Post $post, SocialDistributor $social): JsonResponse
    {
        $this->authorize('social.publish');
        $data = $request->validate(['integration' => ['required', 'integer'], 'message' => ['nullable', 'string', 'max:5000']]);
        $integration = SocialIntegration::query()->findOrFail($data['integration']);
        $text = $social->preview($post, $integration, $data['message'] ?? null);

        return response()->json(['text' => $text, 'length' => mb_strlen($text), 'max' => $integration->connector()->maxLength()]);
    }
}
