<x-layouts.admin :title="$album->exists ? 'Album : '.$album->title : 'Nouvel album'" :breadcrumbs="['Galerie photo' => route('admin.albums.index')]">
    <form method="POST" action="{{ $album->exists ? route('admin.albums.update', $album) : route('admin.albums.store') }}" novalidate>
        @csrf @if($album->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="card card-body grid gap-5 sm:grid-cols-2">
                <x-admin.input name="title" label="Titre" :value="$album->title" required class="sm:col-span-2" />
                <x-admin.textarea name="description" label="Description" :value="$album->description" rows="3" maxlength="1000" class="sm:col-span-2" />
                <x-admin.select name="site_id" label="Implantation" :options="$sites->pluck('name', 'id')" :value="$album->site_id" placeholder="Les deux centres" />
                <x-admin.input name="event_date" type="date" label="Date de l’événement" :value="$album->event_date?->format('Y-m-d')" />
                <x-admin.input name="sort_order" type="number" label="Ordre" :value="$album->sort_order ?? 0" min="0" />
                <x-admin.input name="slug" label="Adresse (slug)" :value="$album->slug" />
            </div>
            <x-admin.publication :model="$album" />
        </div>
        <x-admin.form-actions :cancel="route('admin.albums.index')" :label="$album->exists ? 'Enregistrer l’album' : 'Créer l’album'" />
    </form>

    @if ($album->exists)
        <section class="mt-6" aria-labelledby="photos-title">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
                <div><h2 id="photos-title" class="text-h3">Photos ({{ $album->photos->count() }})</h2><p class="meta">La première photo sert de couverture. Renseignez une légende et une description pour chaque photo.</p></div>
            </div>
            <form method="POST" action="{{ route('admin.albums.photos.store', $album) }}" enctype="multipart/form-data" class="card card-body mb-4 flex flex-wrap items-end gap-4">@csrf
                <div class="min-w-64 flex-1">
                    <label for="photos" class="field-label">Ajouter des photos</label>
                    <input id="photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" class="field py-2.5" required>
                    <p class="field-hint">Jusqu’à 30 photos à la fois, 8 Mo maximum chacune. Elles sont optimisées automatiquement.</p>
                    @error('photos')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                    @error('photos.*')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary"><x-icon name="upload" /> Téléverser</button>
            </form>
            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($album->photos as $photo)
                    <li class="card overflow-hidden">
                        <div class="relative">
                            <x-picture :path="$photo->path" size="sm" :alt="$photo->altText()" class="aspect-[4/3] w-full" />
                            @if ($loop->first)<span class="badge badge-primary absolute left-2 top-2"><x-icon name="star" /> Couverture</span>@endif
                        </div>
                        <form method="POST" action="{{ route('admin.photos.update', $photo) }}" class="space-y-3 p-4">@csrf @method('PATCH')
                            <div><label class="sr-only" for="cap-{{ $photo->id }}">Légende</label><input id="cap-{{ $photo->id }}" name="caption" value="{{ $photo->caption }}" class="field min-h-10 py-1.5 text-sm" placeholder="Légende" maxlength="500"></div>
                            <div><label class="sr-only" for="alt-{{ $photo->id }}">Description pour les lecteurs d’écran</label><input id="alt-{{ $photo->id }}" name="alt" value="{{ $photo->alt }}" class="field min-h-10 py-1.5 text-sm" placeholder="Description de l’image (accessibilité)" maxlength="180"></div>
                            <div class="flex items-center gap-1">
                                <button class="btn btn-secondary btn-sm">Enregistrer</button>
                                @unless ($loop->first)<button form="cover-{{ $photo->id }}" class="btn btn-ghost btn-sm" title="Définir comme couverture"><x-icon name="star" class="[--icon-size:1rem]" /><span class="sr-only">Définir comme couverture</span></button>@endunless
                                <button form="del-{{ $photo->id }}" class="btn btn-ghost btn-icon btn-sm ml-auto text-danger" title="Supprimer"><x-icon name="trash-2" class="[--icon-size:1rem]" /><span class="sr-only">Supprimer</span></button>
                            </div>
                        </form>
                        <form id="cover-{{ $photo->id }}" method="POST" action="{{ route('admin.photos.cover', $photo) }}">@csrf</form>
                        <form id="del-{{ $photo->id }}" method="POST" action="{{ route('admin.photos.destroy', $photo) }}" data-confirm="Supprimer cette photo ?" data-confirm-label="Supprimer">@csrf @method('DELETE')</form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.admin>
