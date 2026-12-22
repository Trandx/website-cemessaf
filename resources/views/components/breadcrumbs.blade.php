@props(['items' => []])
<nav aria-label="Fil d’Ariane" class="text-sm">
    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-subtle [--icon-size:0.9rem]">
        <li><a href="{{ route('home') }}" class="link-quiet inline-flex items-center gap-1"><x-icon name="house" /> Accueil</a></li>
        @foreach ($items as $label => $url)
            <li class="flex items-center gap-2">
                <x-icon name="chevron-right" />
                @if ($loop->last)
                    <span aria-current="page" class="font-medium text-strong">{{ \Illuminate\Support\Str::limit($label, 60) }}</span>
                @else
                    <a href="{{ $url }}" class="link-quiet">{{ $label }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
