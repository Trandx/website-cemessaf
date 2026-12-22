<x-layouts.public :seo="$seo">
    <article>
        <header class="border-b border-line bg-muted">
            <div class="container-site pb-8 pt-8">
                <x-breadcrumbs :items="[$meta['label'] => route($meta['route'].'.index'), $post->title => url()->current()]" />
                <div class="mt-5 max-w-4xl">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($post->category)<a href="{{ route($meta['route'].'.index', ['categorie' => $post->category->slug]) }}" class="badge badge-primary no-underline">{{ $post->category->name }}</a>@endif
                        @if ($post->site)<span class="badge"><x-icon name="map-pin" /> {{ $post->site->city }}</span>@endif
                    </div>
                    <h1 class="mt-5">{{ fr_typo($post->title) }}</h1>
                    @if ($post->excerpt)<p class="lead measure mt-5">{{ $post->excerpt }}</p>@endif
                    <p class="meta mt-4 flex flex-wrap gap-x-6 gap-y-2">
                        <span class="inline-flex items-center gap-2 [--icon-size:1rem]"><x-icon name="calendar" /> Publié le <time datetime="{{ $post->published_at?->toIso8601String() }}">{{ $post->published_at?->translatedFormat('j F Y') }}</time></span>
                        <span class="inline-flex items-center gap-2 [--icon-size:1rem]"><x-icon name="clock" /> Lecture : {{ $post->readingMinutes() }} min</span>
                        @if ($post->author)<span class="inline-flex items-center gap-2 [--icon-size:1rem]"><x-icon name="user" /> {{ $post->author->name }}</span>@endif
                    </p>
                </div>
            </div>
        </header>

        <div class="section pt-8">
            <div class="container-site">
                @if ($post->isEvent() && $post->event_starts_at)
                    <div class="mb-6 grid max-w-3xl gap-4 rounded-card border border-line p-4 sm:grid-cols-2">
                        <p class="flex gap-3"><x-icon name="calendar-days" class="mt-1 text-primary" /><span><span class="block font-bold text-strong">Date</span>
                            {{ $post->event_starts_at->translatedFormat('l j F Y, H\hi') }}@if($post->event_ends_at)<br>jusqu’au {{ $post->event_ends_at->translatedFormat('l j F Y, H\hi') }}@endif</span></p>
                        @if ($post->event_location)<p class="flex gap-3"><x-icon name="map-pin" class="mt-1 text-primary" /><span><span class="block font-bold text-strong">Lieu</span>{{ $post->event_location }}</span></p>@endif
                        @if ($post->event_participation)
                            <div class="flex gap-3 sm:col-span-2"><x-icon name="ticket" class="mt-1 text-primary" /><div><p class="font-bold text-strong">Modalités de participation</p><div class="prose-site text-sm">{!! \App\Support\Markdown::toHtml($post->event_participation) !!}</div></div></div>
                        @endif
                        @if ($post->event_registration_url)
                            <p class="sm:col-span-2"><a href="{{ $post->event_registration_url }}" class="btn btn-primary btn-sm" target="_blank" rel="noopener"><x-icon name="external-link" /> S’inscrire</a></p>
                        @endif
                    </div>
                @endif

                @if ($post->cover_path)
                    <figure class="mb-6">
                        <x-picture :path="$post->cover_path" :alt="$post->cover_alt ?? ''" size="lg" :eager="true" sizes="(min-width: 1216px) 1100px, 100vw" class="aspect-[21/10] w-full rounded-card" />
                        @if ($post->cover_alt && $post->cover_alt !== 'Illustration')<figcaption class="meta mt-3">{{ $post->cover_alt }}</figcaption>@endif
                    </figure>
                @endif

                <div class="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_18rem]">
                    <div>
                        <div class="prose-site text-lg">{!! $post->html() !!}</div>
                        <x-content-media :model="$post" />
                        <x-documents :documents="$post->documents" />
                        <x-share :url="$post->publicUrl()" :title="$post->title" class="mt-8 border-t border-line pt-8" />
                    </div>
                    <aside class="space-y-4">
                        <x-content-contacts :model="$post" />
                    </aside>
                </div>
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="section-tight bg-muted" aria-labelledby="related-title">
            <div class="container-site">
                <h2 id="related-title" class="text-h3 mb-5">À lire aussi</h2>
                <div class="grid gap-4 md:grid-cols-3">@foreach ($related as $r)<x-post-card :post="$r" />@endforeach</div>
            </div>
        </section>
    @endif
</x-layouts.public>
