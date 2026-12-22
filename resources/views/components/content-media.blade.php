@props(['model'])
{{-- Galerie d'images et vidéos rattachées à une page, une actualité ou un événement. --}}
@php
    $items = $model->relationLoaded('mediaItems') ? $model->mediaItems : $model->mediaItems()->get();
    $images = $items->where('collection', 'gallery')->where('kind', 'image');
    $videos = $items->where('collection', 'videos');
@endphp
@if ($videos->isNotEmpty())
    <section {{ $attributes->class('mt-6') }} aria-labelledby="videos-{{ $model->getKey() }}">
        <h2 id="videos-{{ $model->getKey() }}" class="text-h4 mb-3">Vidéos</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($videos as $v)
                <figure>
                    @if ($v->isYoutube())
                        <div class="yt rounded-md" data-yt="{{ $v->youtube_id }}" data-title="{{ $v->caption ?: 'Vidéo' }}">
                            <div class="yt-fallback" aria-hidden="true"></div>
                            <img src="https://i.ytimg.com/vi/{{ $v->youtube_id }}/hqdefault.jpg" alt="" loading="lazy" decoding="async">
                            <button type="button" class="yt-play"><span class="yt-play-icon"><x-icon name="play" class="translate-x-0.5 fill-current" /></span><span class="sr-only">Lire la vidéo{{ $v->caption ? ' : '.$v->caption : '' }}</span></button>
                            <noscript><a href="{{ $v->url() }}" class="btn btn-inverse absolute inset-x-3 bottom-3">Voir la vidéo sur YouTube</a></noscript>
                        </div>
                    @elseif ($v->isVideoFile())
                        <video controls preload="metadata" class="aspect-video w-full rounded-md bg-black" @if($v->caption) aria-label="{{ $v->caption }}" @endif>
                            <source src="{{ $v->url() }}" type="{{ $v->mime_type }}">
                            <a href="{{ $v->url() }}">Télécharger la vidéo</a>
                        </video>
                    @endif
                    @if ($v->caption)<figcaption class="meta mt-1.5">{{ $v->caption }}</figcaption>@endif
                </figure>
            @endforeach
        </div>
    </section>
@endif
@if ($images->isNotEmpty())
    <section {{ $attributes->class('mt-6') }} aria-labelledby="gallery-{{ $model->getKey() }}">
        <h2 id="gallery-{{ $model->getKey() }}" class="text-h4 mb-3">Galerie</h2>
        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach ($images as $img)
                <li>
                    <a href="{{ $img->url('lg') }}" data-lightbox="content-{{ $model->getKey() }}" data-caption="{{ $img->caption }}" class="group block overflow-hidden rounded-md">
                        <x-picture :path="$img->path" :alt="$img->altText()" sizes="(min-width: 1024px) 260px, 50vw" class="aspect-[4/3] w-full object-cover transition duration-500 group-hover:scale-[1.03]" />
                        <span class="sr-only">Agrandir</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
