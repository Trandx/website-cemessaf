@props(['label', 'autoplay' => false, 'perView' => 1, 'controlsClass' => ''])
<div {{ $attributes->class('carousel') }} data-carousel data-autoplay="{{ $autoplay ? 'true' : 'false' }}" data-per-view="{{ $perView }}"
     role="region" aria-roledescription="carrousel" aria-label="{{ $label }}">
    <div class="carousel-viewport">
        <div class="carousel-track">
            {{ $slot }}
        </div>
    </div>
    <p class="sr-only" data-carousel-status aria-live="polite"></p>
    <div class="carousel-controls {{ $controlsClass }}">
        <div class="carousel-dots" role="group" aria-label="Choisir l’élément à afficher"></div>
        <button type="button" class="carousel-btn" data-carousel-toggle aria-label="Mettre en pause le défilement automatique">
            <x-icon name="pause" data-icon-pause /><x-icon name="play" data-icon-play hidden />
        </button>
        <button type="button" class="carousel-btn" data-carousel-prev aria-label="Élément précédent"><x-icon name="chevron-left" /></button>
        <button type="button" class="carousel-btn" data-carousel-next aria-label="Élément suivant"><x-icon name="chevron-right" /></button>
    </div>
</div>
