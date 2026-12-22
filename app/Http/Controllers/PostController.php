<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Support\Media;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Actualités (type = news) et événements (type = event).
 */
class PostController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->route('type');
        $meta = Post::TYPES[$type];
        $category = $request->filled('categorie')
            ? Category::query()->where('slug', (string) $request->query('categorie'))->first()
            : null;

        $query = Post::query()->published()->where('type', $type)->with('category', 'site')
            ->when($category, fn ($q) => $q->where('category_id', $category->id));

        $query = $type === 'event'
            ? $query->orderByRaw('CASE WHEN COALESCE(event_ends_at, event_starts_at) >= ? THEN 0 ELSE 1 END', [now()->startOfDay()])->orderBy('event_starts_at')
            : $query->latest('published_at');

        return view('public.posts.index', [
            'type' => $type,
            'meta' => $meta,
            'posts' => $query->paginate(9)->withQueryString(),
            'categories' => Category::query()->whereHas('posts', fn ($q) => $q->published()->where('type', $type))->orderBy('sort_order')->get(),
            'currentCategory' => $category,
            'featured' => $type === 'news' && ! $category && ! $request->filled('page')
                ? Post::query()->published()->news()->where('is_featured', true)->latest('published_at')->limit(5)->get()
                : collect(),
            'seo' => Seo::make($category ? $meta['label'].' : '.$category->name : $meta['label'], $type === 'news'
                ? 'Toutes les actualités du CEMESSAF : vie des centres, informations pratiques, prévention.'
                : 'Les événements organisés par le CEMESSAF à Yaoundé et à Douala.'),
        ]);
    }

    public function show(Request $request, Post $post): View
    {
        $type = $request->route('type');
        abort_unless($post->isPublished() && $post->type === $type, 404);

        $seo = Seo::make($post->seo_title ?: $post->title, $post->seo_description ?: $post->excerpt, Media::url($post->cover_path, 'lg'), 'article', [
            array_filter([
                '@type' => $post->isEvent() ? 'Event' : 'NewsArticle',
                'headline' => $post->title,
                'name' => $post->title,
                'description' => $post->excerpt,
                'image' => Media::url($post->cover_path, 'lg'),
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'startDate' => $post->event_starts_at?->toIso8601String(),
                'endDate' => $post->event_ends_at?->toIso8601String(),
                'location' => $post->isEvent() && $post->event_location ? ['@type' => 'Place', 'name' => $post->event_location, 'address' => $post->event_location] : null,
                'publisher' => $post->isEvent() ? null : ['@id' => url('/').'#organisation'],
                'organizer' => $post->isEvent() ? ['@id' => url('/').'#organisation'] : null,
                'mainEntityOfPage' => $post->publicUrl(),
            ]),
        ]);
        $seo->publishedAt = $post->published_at?->toIso8601String();

        return view('public.posts.show', [
            'type' => $type,
            'meta' => Post::TYPES[$type],
            'post' => $post->load('category', 'site', 'documents', 'author', 'mediaItems'),
            'related' => Post::query()->published()->where('type', $type)->whereKeyNot($post->id)->with('category', 'site')
                ->when($post->category_id, fn ($q) => $q->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$post->category_id]))
                ->latest('published_at')->limit(3)->get(),
            'seo' => $seo,
        ]);
    }
}
