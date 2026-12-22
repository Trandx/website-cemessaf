<x-layouts.public :seo="$seo">
    <div class="border-b border-line bg-muted">
        <div class="container-site pb-6 pt-8">
            <x-breadcrumbs :items="['Vidéos' => route('videos.index'), $video->title => url()->current()]" />
        </div>
    </div>
    <div class="section pt-6">
        <div class="container-site grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <article>
                <x-video-player :video="$video" :eager="true" :show-title="false" />
                <h1 class="mt-5 text-h2">{{ $video->title }}</h1>
                <p class="meta mt-3 flex flex-wrap gap-x-5 gap-y-1">
                    @if ($video->displayDate())<span>Publiée le {{ $video->displayDate()->translatedFormat('j F Y') }}</span>@endif
                    @if ($video->site)<a href="{{ route('sites.show', $video->site) }}">Centre de {{ $video->site->city }}</a>@endif
                    <a href="{{ $video->watchUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 [--icon-size:0.9rem]">Voir sur YouTube <x-icon name="external-link" /></a>
                </p>
                @if ($video->description)<div class="prose-site mt-4">{!! \App\Support\Markdown::toHtml($video->description) !!}</div>@endif

                <nav aria-label="Navigation entre les vidéos" class="mt-6 grid gap-3 border-t border-line pt-8 sm:grid-cols-2">
                    @if ($previous)
                        <a href="{{ route('videos.show', $previous) }}" class="card card-link flex items-center gap-3 p-4 no-underline"><x-icon name="chevron-left" class="text-primary" /><span><span class="meta block">Vidéo précédente</span><span class="font-bold text-strong">{{ $previous->title }}</span></span></a>
                    @else <span></span> @endif
                    @if ($next)
                        <a href="{{ route('videos.show', $next) }}" class="card card-link flex items-center justify-end gap-3 p-4 text-right no-underline"><span><span class="meta block">Vidéo suivante</span><span class="font-bold text-strong">{{ $next->title }}</span></span><x-icon name="chevron-right" class="text-primary" /></a>
                    @endif
                </nav>
            </article>

            <aside aria-labelledby="playlist-title">
                <h2 id="playlist-title" class="text-h4">Toutes les vidéos <span class="meta">({{ $playlist->count() }})</span></h2>
                <ol class="mt-4 space-y-2">
                    @foreach ($playlist as $item)
                        <li>
                            <a href="{{ route('videos.show', $item) }}" @if($item->is($video)) aria-current="page" @endif
                               class="flex items-center gap-3 rounded-md p-2 no-underline {{ $item->is($video) ? 'bg-primary-soft' : 'hover:bg-muted' }}">
                                <span class="relative aspect-video w-28 shrink-0 overflow-hidden rounded-sm bg-inverse">
                                    <img src="{{ $item->thumbnailUrl('mqdefault') }}" alt="" loading="lazy" class="size-full object-cover" data-yt-thumb>
                                </span>
                                <span class="text-sm font-bold {{ $item->is($video) ? 'text-primary-strong' : 'text-strong' }}">{{ $item->title }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </aside>
        </div>
    </div>
</x-layouts.public>
