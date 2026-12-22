@props(['video', 'eager' => false, 'showTitle' => true])
{{-- Façade : seule la miniature est chargée ; le lecteur YouTube officiel est inséré au clic. --}}
<div {{ $attributes->class('yt') }} data-yt="{{ $video->youtube_id }}" data-title="{{ $video->title }}">
    <div class="yt-fallback" aria-hidden="true"></div>
    <img src="{{ $video->poster_path ? \App\Support\Media::url($video->poster_path, 'lg') : $video->thumbnailUrl('hqdefault') }}" alt="" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">
    <button type="button" class="yt-play">
        <span class="yt-play-icon"><x-icon name="play" class="translate-x-0.5 fill-current" /></span>
        @if ($showTitle)<span class="yt-title">{{ $video->title }}</span>@endif
        <span class="sr-only">Lire la vidéo : {{ $video->title }}</span>
    </button>
    <noscript><a href="{{ $video->watchUrl() }}" class="absolute inset-x-4 bottom-4 btn btn-inverse">Voir la vidéo sur YouTube</a></noscript>
</div>
