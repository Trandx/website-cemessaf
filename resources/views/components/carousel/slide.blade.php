@props(['index' => 0, 'total' => 1])
<div {{ $attributes->class('carousel-slide') }} role="group" aria-roledescription="élément" aria-label="{{ $index + 1 }} sur {{ $total }}">
    {{ $slot }}
</div>
