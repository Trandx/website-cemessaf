@props(['model', 'videos' => true])
{{-- Galerie d'images et vidéos rattachées au contenu --}}
<div class="card">
    <div class="card-header"><h2 class="card-title">Images et vidéos</h2><span class="meta">{{ $model->exists ? $model->mediaItems->count() : 0 }} média(s)</span></div>
    <div class="card-body space-y-3">
        @if ($model->exists && $model->mediaItems->isNotEmpty())
            <ul class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($model->mediaItems as $item)
                    <li class="overflow-hidden rounded-md border border-line">
                        <div class="relative aspect-video bg-sunken">
                            @if ($item->isImage())
                                <img src="{{ $item->url('sm') }}" alt="" class="absolute inset-0 size-full object-cover">
                            @elseif ($item->isYoutube())
                                <img src="https://i.ytimg.com/vi/{{ $item->youtube_id }}/mqdefault.jpg" alt="" class="absolute inset-0 size-full object-cover" data-yt-thumb>
                                <span class="badge absolute left-1 top-1"><x-icon name="circle-play" /> YouTube</span>
                            @else
                                <video src="{{ $item->url() }}" class="absolute inset-0 size-full object-cover" preload="metadata" muted></video>
                                <span class="badge absolute left-1 top-1"><x-icon name="film" /> Vidéo</span>
                            @endif
                            <label class="absolute right-1 top-1 inline-flex items-center gap-1 rounded-md bg-card px-1.5 py-0.5 text-xs font-bold text-danger shadow-sm">
                                <input type="checkbox" name="remove_media[]" value="{{ $item->id }}" class="checkbox"> Retirer
                            </label>
                        </div>
                        <div class="space-y-1 p-2">
                            <label class="sr-only" for="mc-{{ $item->id }}">Légende</label>
                            <input id="mc-{{ $item->id }}" name="media_caption[{{ $item->id }}]" value="{{ old('media_caption.'.$item->id, $item->caption) }}" class="field field-sm" placeholder="Légende" maxlength="500">
                            @if ($item->isImage())
                                <label class="sr-only" for="ma-{{ $item->id }}">Description (accessibilité)</label>
                                <input id="ma-{{ $item->id }}" name="media_alt[{{ $item->id }}]" value="{{ old('media_alt.'.$item->id, $item->alt) }}" class="field field-sm" placeholder="Description de l’image" maxlength="180">
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="grid gap-3 md:grid-cols-2">
            <div>
                <label for="f-gallery" class="field-label">Ajouter des images</label>
                <input id="f-gallery" type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" class="field">
                <p class="field-hint">JPEG, PNG ou WebP, 8 Mo max. Optimisées automatiquement.</p>
                @error('gallery.*')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                @can('media.view')
                    <div class="mt-2" data-gallery-picks>
                        <button type="button" class="btn btn-secondary btn-sm" data-media-pick="gallery"><x-icon name="images" /> Ajouter depuis la médiathèque</button>
                        <ul class="mt-2 grid grid-cols-4 gap-1.5" data-gallery-list aria-label="Images choisies dans la médiathèque"></ul>
                    </div>
                @endcan
            </div>
            @if ($videos)
                <div>
                    <label for="f-video_files" class="field-label">Ajouter des vidéos</label>
                    <input id="f-video_files" type="file" name="video_files[]" multiple accept="video/mp4,video/webm,video/quicktime" class="field">
                    <p class="field-hint">MP4, WebM ou MOV, {{ intdiv(config('security.uploads.video_max_kb'), 1024) }} Mo max. Utilisées aussi pour la diffusion YouTube.</p>
                    @error('video_files.*')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                </div>
                <x-admin.textarea name="video_urls" label="Liens de vidéos YouTube" rows="2" class="md:col-span-2" hint="Une URL par ligne (youtube.com/watch?v=…, youtu.be/…)." />
            @endif
        </div>
    </div>
</div>
