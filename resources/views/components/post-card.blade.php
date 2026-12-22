@props(['post', 'headingLevel' => 3])
<article {{ $attributes->class('card card-link flex h-full flex-col overflow-hidden') }}>
    <x-picture :path="$post->cover_path" :alt="''" sizes="(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw" class="aspect-[16/10] w-full" />
    <div class="card-body flex flex-1 flex-col gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @if ($post->isEvent() && $post->event_starts_at)
                <span class="badge badge-primary"><x-icon name="calendar" /> {{ $post->event_starts_at->translatedFormat('j F Y') }}</span>
            @endif
            @if ($post->category)
                <span class="badge">{{ $post->category->name }}</span>
            @endif
        </div>
        <h{{ $headingLevel }} class="text-h4">
            <a href="{{ $post->publicUrl() }}" class="stretched text-strong no-underline">{{ fr_typo($post->title) }}</a>
        </h{{ $headingLevel }}>
        @if ($post->excerpt)
            <p class="text-sm text-subtle">{{ \Illuminate\Support\Str::limit($post->excerpt, 150) }}</p>
        @endif
        <p class="meta mt-auto pt-2">
            @if ($post->isEvent())
                {{ $post->event_location ?? $post->site?->city }}
            @else
                <time datetime="{{ $post->published_at?->toDateString() }}">Publié le {{ $post->published_at?->translatedFormat('j F Y') }}</time>
            @endif
        </p>
    </div>
</article>
