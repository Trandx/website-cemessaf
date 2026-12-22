<x-layouts.public :seo="$seo">
    <x-page-header title="Galerie" lead="Les visuels du CEMESSAF, classés par thème et par événement." :breadcrumbs="['Médiathèque' => route('gallery.index'), 'Galerie' => route('gallery.index')]">
        <a href="{{ route('videos.index') }}" class="btn btn-secondary btn-sm"><x-icon name="monitor-play" /> Voir les vidéos</a>
    </x-page-header>
    <div class="section">
        <div class="container-site">
            @if ($albums->isEmpty())
                <x-empty-state icon="images" title="La galerie est en préparation">Les photographies du CEMESSAF seront publiées ici.</x-empty-state>
            @else
                <h2 class="sr-only">Albums</h2>
                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($albums as $album)
                        <li class="group card card-link overflow-hidden">
                            <div class="overflow-hidden"><x-picture :path="$album->cover?->path" alt="" sizes="(min-width: 1024px) 380px, 50vw" class="aspect-[4/3] w-full transition duration-500 group-hover:scale-105" /></div>
                            <div class="card-body">
                                <h3 class="text-h4"><a href="{{ route('gallery.show', $album) }}" class="stretched text-strong no-underline">{{ $album->title }}</a></h3>
                                <p class="meta mt-1">{{ $album->photos_count }} {{ \Illuminate\Support\Str::plural('visuel', $album->photos_count) }}@if($album->site), {{ $album->site->city }}@endif @if($album->event_date), {{ $album->event_date->translatedFormat('F Y') }}@endif</p>
                                @if ($album->description)<p class="mt-3 text-sm text-subtle">{{ \Illuminate\Support\Str::limit($album->description, 120) }}</p>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-layouts.public>
