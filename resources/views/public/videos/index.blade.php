<x-layouts.public :seo="$seo">
    <x-page-header title="Vidéos" lead="Découvrez nos centres et nos spécialités en vidéo." :breadcrumbs="['Médiathèque' => route('gallery.index'), 'Vidéos' => route('videos.index')]">
        @if ($settings['youtube_channel_url'] ?? null)
            <a href="{{ $settings['youtube_channel_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm"><x-icon name="circle-play" /> Notre chaîne YouTube</a>
        @endif
    </x-page-header>
    <div class="section pt-8">
        <div class="container-site">
            @if (! $featured)
                <x-empty-state icon="monitor-play" title="Aucune vidéo publiée pour le moment">Les vidéos de la chaîne YouTube du CEMESSAF seront bientôt disponibles ici.</x-empty-state>
            @else
                <section aria-labelledby="featured-video" class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                    <div>
                        <x-video-player :video="$featured" :eager="true" :show-title="false" />
                    </div>
                    <div>
                        @if ($featured->is_featured)<span class="badge badge-primary"><x-icon name="star" /> À la une</span>@endif
                        <h2 id="featured-video" class="mt-3 text-h3">{{ $featured->title }}</h2>
                        <p class="meta mt-2">@if($featured->displayDate())Publiée le {{ $featured->displayDate()->translatedFormat('j F Y') }}@endif @if($featured->site), centre de {{ $featured->site->city }}@endif</p>
                        @if ($featured->description)<p class="mt-4">{{ \App\Support\Markdown::excerpt($featured->description, 300) }}</p>@endif
                        <a href="{{ route('videos.show', $featured) }}" class="btn btn-secondary btn-sm mt-4">Ouvrir la page de la vidéo</a>

                        @if ($recent->count() > 1)
                            <h3 class="mt-6 text-h4">Vidéos récentes</h3>
                            <ul class="mt-3 space-y-2">
                                @foreach ($recent as $r)
                                    <li><a href="{{ route('videos.show', $r) }}" class="flex items-center gap-3 rounded-md p-2 no-underline hover:bg-muted">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-accent-soft text-accent [--icon-size:1rem]"><x-icon name="play" /></span>
                                        <span class="font-medium text-strong">{{ $r->title }}</span></a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>

                @if ($videos->isNotEmpty())
                    <section class="mt-10" aria-labelledby="all-videos">
                        <h2 id="all-videos" class="text-h3 mb-5">Toutes les vidéos</h2>
                        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($videos as $video)
                                <li>
                                    <x-video-player :video="$video" :show-title="false" />
                                    <h3 class="mt-4 text-h4"><a href="{{ route('videos.show', $video) }}" class="text-strong no-underline hover:underline">{{ $video->title }}</a></h3>
                                    @if ($video->displayDate())<p class="meta">{{ $video->displayDate()->translatedFormat('j F Y') }}</p>@endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endif
        </div>
    </div>
</x-layouts.public>
