<x-layouts.admin title="Vidéos YouTube" subtitle="Vidéos de la chaîne YouTube du CEMESSAF intégrées au site.">
    <x-slot:actions><a href="{{ route('admin.videos.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Ajouter une vidéo</a></x-slot:actions>
    @if ($videos->isEmpty())
        <x-empty-state icon="monitor-play" title="Aucune vidéo" :action="route('admin.videos.create')" action-label="Ajouter une vidéo">Collez simplement l’URL d’une vidéo YouTube.</x-empty-state>
    @else
        <ul class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($videos as $video)
                <li class="card flex flex-col overflow-hidden">
                    <div class="relative aspect-video bg-inverse">
                        <div class="yt-fallback"></div>
                        @if ($video->youtube_id)<img src="{{ $video->thumbnailUrl('mqdefault') }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover" data-yt-thumb>@endif
                        @unless ($video->youtube_id)<span class="absolute inset-0 grid place-items-center p-4 text-center text-sm font-bold text-white"><span><x-icon name="link" class="block mx-auto mb-2" />URL YouTube à renseigner</span></span>@endunless
                        @if ($video->is_featured)<span class="badge badge-primary absolute left-3 top-3"><x-icon name="star" /> À la une</span>@endif
                    </div>
                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <a href="{{ route('admin.videos.edit', $video) }}" class="font-bold text-strong no-underline hover:underline">{{ $video->title }}</a>
                        <p class="meta">{{ $video->site?->city ?? 'Les deux centres' }}@if($video->youtube_id), ID {{ $video->youtube_id }}@endif</p>
                        <div class="mt-auto flex items-center justify-between gap-2 pt-2">
                            <x-admin.status-badge :model="$video" />
                            <x-admin.row-actions :model="$video" :edit="route('admin.videos.edit', $video)" type="videos" :view="$video->youtube_id ? route('videos.show', $video) : null">
                                <x-admin.delete-form :action="route('admin.videos.destroy', $video)" :label="'la vidéo « '.$video->title.' »'" /></x-admin.row-actions>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $videos->links() }}
    @endif
</x-layouts.admin>
