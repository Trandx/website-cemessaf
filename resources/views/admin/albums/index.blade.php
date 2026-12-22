<x-layouts.admin title="Galerie photo" subtitle="Albums classés par thème ou par événement.">
    <x-slot:actions><a href="{{ route('admin.albums.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Nouvel album</a></x-slot:actions>
    @if ($albums->isEmpty())
        <x-empty-state icon="images" title="Aucun album" :action="route('admin.albums.create')" action-label="Créer un album">Créez un album, puis ajoutez-y vos photos.</x-empty-state>
    @else
        <ul class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($albums as $album)
                <li class="card flex flex-col overflow-hidden">
                    <x-picture :path="$album->cover?->path" class="aspect-[16/10] w-full" />
                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <a href="{{ route('admin.albums.edit', $album) }}" class="font-bold text-strong no-underline hover:underline">{{ $album->title }}</a>
                        <p class="meta">{{ $album->photos_count }} photo(s)@if($album->site), {{ $album->site->city }}@endif</p>
                        <div class="mt-auto flex items-center justify-between pt-2">
                            <x-admin.status-badge :model="$album" />
                            <x-admin.row-actions :model="$album" :edit="route('admin.albums.edit', $album)" type="albums" :view="route('gallery.show', $album)">
                                <x-admin.delete-form :action="route('admin.albums.destroy', $album)" :label="'l’album « '.$album->title.' » et toutes ses photos'" /></x-admin.row-actions>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $albums->links() }}
    @endif
</x-layouts.admin>
