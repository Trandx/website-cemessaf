@props(['path', 'alt' => '', 'sizes' => '100vw', 'size' => 'md', 'eager' => false])
@if ($path)
    <img src="{{ \App\Support\Media::url($path, $size) }}"
         srcset="{{ \App\Support\Media::srcset($path) }}"
         sizes="{{ $sizes }}"
         alt="{{ $alt }}"
         loading="{{ $eager ? 'eager' : 'lazy' }}"
         decoding="async"
         @if($eager) fetchpriority="high" @endif
         {{ $attributes->class('object-cover') }}>
@else
    <div {{ $attributes->class('bg-sunken grid place-items-center text-subtle') }} aria-hidden="true">
        <img src="{{ asset('images/logo-cemessaf.svg') }}" alt="" class="size-12 opacity-30">
    </div>
@endif
