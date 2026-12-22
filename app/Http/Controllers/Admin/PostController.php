<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContentRequest;
use App\Http\Requests\Admin\PostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\Site;
use App\Models\SocialIntegration;
use App\Models\User;
use App\Services\Social\SocialDistributor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Actualités (type = news) et événements (type = event). */
class PostController extends Controller
{
    use HandlesContent;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Post::class);
        $type = $request->query('type') === 'event' ? 'event' : 'news';
        $status = in_array($request->query('statut'), ['draft', 'scheduled', 'published', 'archived'], true) ? $request->query('statut') : null;

        return view('admin.posts.index', [
            'type' => $type,
            'status' => $status,
            'posts' => Post::query()->where('type', $type)->with('category', 'author', 'site')->withCount('socialPublications')
                ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->notArchived())
                ->when($request->integer('categorie'), fn ($q, $id) => $q->where('category_id', $id))
                ->when($request->filled('q'), fn ($q) => $q->whereLike('title', '%'.$request->string('q').'%'))
                ->when($type === 'event', fn ($q) => $q->orderByDesc('event_starts_at'), fn ($q) => $q->orderByRaw('published_at IS NULL DESC')->orderByDesc('published_at'))
                ->paginate(\App\Support\Settings::perPage())->withQueryString(),
            'categories' => Category::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Post::class);

        return view('admin.posts.form', $this->formData(new Post([
            'type' => $request->query('type') === 'event' ? 'event' : 'news',
            'status' => 'draft',
            'author_id' => $request->user()->id,
        ])));
    }

    public function store(PostRequest $request, SocialDistributor $social): RedirectResponse
    {
        $this->authorize('create', Post::class);
        $data = $this->withAllowedStatus($request->safe()->except(ContentRequest::nonModelFields()), Post::class);
        $post = Post::create($this->withAuthor($data, $request));
        $this->persistRelated($request, $post, $social);
        $this->audit('content.created', "Création : « {$post->title} »", $post, ['type' => $post->type, 'status' => $post->status->value]);

        return redirect()->route('admin.posts.edit', $post)->with('success', $this->savedMessage($post, true));
    }

    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        return view('admin.posts.form', $this->formData($post->load('documents', 'mediaItems', 'socialPublications.integration')));
    }

    public function update(PostRequest $request, Post $post, SocialDistributor $social): RedirectResponse
    {
        $this->authorize('update', $post);
        $post->update($this->withAuthor($this->withAllowedStatus($request->safe()->except(ContentRequest::nonModelFields()), $post), $request));
        $changes = $this->changedFields($post);
        $this->persistRelated($request, $post, $social);
        $this->audit('content.updated', "Modification de « {$post->title} »", $post, ['fields' => $changes]);

        return redirect()->route('admin.posts.edit', $post)->with('success', $this->savedMessage($post, false));
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);
        $this->deleteDocuments($post);
        $this->deleteMediaItems($post);
        app(\App\Services\MediaService::class)->deleteImage($post->cover_path, $post);
        $post->delete();
        $this->audit('content.deleted', "Suppression de « {$post->title} »", $post);

        return redirect()->route('admin.posts.index', ['type' => $post->type])->with('success', 'Publication supprimée.');
    }

    private function persistRelated(Request $request, Post $post, SocialDistributor $social): void
    {
        $this->syncImage($request, $post, 'cover', 'cover_path', 'posts');
        $this->storeDocuments($request, $post);
        $this->syncContactProfiles($request, $post);
        $this->syncMediaItems($request, $post);

        // Diffusion sociale (événements) : planifie les publications choisies ;
        // elles partent immédiatement si l'événement est en ligne, sinon à sa publication.
        if ($post->isEvent() && Gate::allows('publish', $post) && $request->has('social')) {
            $social->schedule($post, array_map('intval', (array) $request->input('social', [])), (array) $request->input('social_message', []));
        }
        if ($post->isEvent() && $post->isPublished()) {
            $social->dispatchPending($post);
        }
    }

    /** @param array<string, mixed> $data */
    private function withAuthor(array $data, Request $request): array
    {
        if (! $request->user()->isAtLeast(Role::Editor) || empty($data['author_id'])) {
            unset($data['author_id']);
        }
        if (! $request->route('post')) {
            $data['author_id'] ??= $request->user()->id; // création : auteur = utilisateur courant par défaut
        }

        return $data;
    }

    private function savedMessage(Post $post, bool $created): string
    {
        $what = $post->isEvent() ? 'Événement' : 'Actualité';

        return match (true) {
            $post->isScheduled() => "{$what} programmé(e) pour le ".$post->published_at->translatedFormat('j F Y à H\hi').'.',
            $post->isPublished() => "{$what} ".($created ? 'publié(e)' : 'enregistré(e)').' et en ligne.',
            default => "{$what} enregistré(e) en ".mb_strtolower($post->status->label()).'.',
        };
    }

    /** @return array<string, mixed> */
    private function formData(Post $post): array
    {
        return [
            'post' => $post,
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'sites' => Site::query()->active()->get(),
            'authors' => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'integrations' => \App\Support\Modules::enabled('social') && Gate::allows('publish', $post->exists ? $post : Post::class)
                ? SocialIntegration::query()->where('is_active', true)->orderBy('platform')->orderBy('name')->get()
                : collect(),
        ];
    }
}
