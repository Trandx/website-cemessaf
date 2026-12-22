@props(['url', 'title'])
@php $u = urlencode($url); @endphp
@php $t = urlencode($title); @endphp
<div {{ $attributes->class('flex flex-wrap items-center gap-2') }}>
    <span class="mr-1 text-sm font-bold text-strong">Partager</span>
    <button type="button" class="btn btn-secondary btn-sm" data-share-native data-title="{{ $title }}" data-url="{{ $url }}"><x-icon name="share-2" /> Partager</button>
    <a class="btn btn-ghost btn-sm" href="https://wa.me/?text={{ $t }}%20{{ $u }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
    <a class="btn btn-ghost btn-sm" href="https://www.facebook.com/sharer/sharer.php?u={{ $u }}" target="_blank" rel="noopener noreferrer">Facebook</a>
    <a class="btn btn-ghost btn-sm" href="https://www.linkedin.com/sharing/share-offsite/?url={{ $u }}" target="_blank" rel="noopener noreferrer">LinkedIn</a>
    <a class="btn btn-ghost btn-sm" href="mailto:?subject={{ rawurlencode($title) }}&body={{ rawurlencode($url) }}"><x-icon name="mail" /> E-mail</a>
    <button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $url }}"><x-icon name="link" /> <span data-copy-label>Copier le lien</span></button>
</div>
