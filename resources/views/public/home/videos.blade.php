{{-- Vidéos --}}
    <section class="section bg-inverse text-on-inverse" aria-labelledby="{{ $section->anchor() }}">
        <div class="container-site">
            <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <h2 id="{{ $section->anchor() }}" class="text-white">{{ $section->displayTitle() }}</h2>
                <a href="{{ route('videos.index') }}" class="btn btn-inverse btn-sm self-start">Toutes les vidéos</a>
            </div>
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1.6fr_1fr]">
                <x-video-player :video="$videos->first()" />
                <ul class="space-y-3">
                    @foreach ($videos->skip(1) as $video)
                        <li>
                            <a href="{{ route('videos.show', $video) }}" class="flex items-center gap-4 rounded-md p-2 text-white no-underline hover:bg-white/10">
                                <span class="relative aspect-video w-36 shrink-0 overflow-hidden rounded-sm bg-white/10">
                                    <img src="{{ $video->thumbnailUrl('mqdefault') }}" alt="" loading="lazy" class="size-full object-cover" data-yt-thumb>
                                </span>
                                <span class="font-bold">{{ $video->title }}</span>
                            </a>
                        </li>
                    @endforeach
                    <li><a href="{{ route('videos.show', $videos->first()) }}" class="text-sm text-on-inverse-muted">Ouvrir la page de « {{ $videos->first()->title }} »</a></li>
                </ul>
            </div>
        </div>
    </section>
