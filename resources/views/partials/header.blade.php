@php
    // Menu principal : Site web › Navigation (mis en cache, état actif calculé par requête).
    $nav = app(\App\Services\MenuService::class)->tree('header');
@endphp

{{-- Bandeau d'accès rapide aux centres --}}
<div class="hidden border-b border-line bg-muted text-sm lg:block">
    <div class="container-site flex h-10 items-center justify-between gap-4">
        <p class="font-medium text-strong">{{ $settings['appointment_note'] }}</p>
        <ul class="flex items-center gap-4">
            @foreach ($navSites as $s)
                @if ($s->primaryPhone())
                    <li>
                        <a href="{{ tel_link($s->primaryPhone()) }}" class="link-quiet inline-flex items-center gap-2 [--icon-size:1rem]">
                            <x-icon name="phone" class="text-primary" />
                            <span><span class="text-subtle">{{ $s->city }}</span> <span class="font-bold text-strong">{{ $s->primaryPhone() }}</span></span>
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
</div>

<header class="site-header">
    <div class="container-site flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3 py-3 text-strong no-underline" aria-label="{{ $settings['site_name'] }}, accueil">
            @php
                $logoMain = $identity->logoUrl('main') ?? asset('images/logo-cemessaf.svg');
                $logoDark = $identity->logoUrl('dark');
                $scheme = app(\App\Services\ThemeService::class)->tokens($currentTheme ?? null)['color_scheme'];
            @endphp
            <picture>
                @if ($logoDark && $scheme === 'auto')<source srcset="{{ $logoDark }}" media="(prefers-color-scheme: dark)">@endif
                <img src="{{ $scheme === 'dark' && $logoDark ? $logoDark : $logoMain }}" alt="" height="44" class="h-11 w-auto max-w-40 object-contain">
            </picture>
            <span class="leading-tight">
                <span class="block text-xl font-extrabold tracking-tight">{{ $settings['site_name'] }}</span>
                <span class="hidden text-xs text-subtle 2xl:block">{{ $settings['site_full_name'] }}</span>
            </span>
        </a>

        <nav aria-label="Navigation principale" class="hidden lg:block">
            <ul class="flex items-center">
                @foreach ($nav as $item)
                    @php $isActive = $item['current']; @endphp
                    <li class="relative" @if($item['children']) data-dropdown @endif>
                        @if ($item['children'])
                            <button type="button" class="nav-link cursor-pointer" data-dropdown-button aria-expanded="false" @if($isActive) aria-current="page" @endif>
                                {{ $item['label'] }} <x-icon name="chevron-down" class="[--icon-size:1rem]" />
                            </button>
                            <div class="nav-dropdown" data-dropdown-menu hidden>
                                <ul>
                                    @foreach ($item['children'] as $child)
                                        <li><a href="{{ $child['url'] }}" @if($child['current']) aria-current="page" @endif @if($child['new_tab']) target="_blank" rel="noopener" @endif><x-icon :name="$child['icon'] ?: 'chevron-right'" class="text-primary" /> {{ $child['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            <a href="{{ $item['url'] }}" class="nav-link" @if($isActive) aria-current="page" @endif @if($item['new_tab']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            @module('appointments')<a href="{{ route('appointments.create') }}" class="btn btn-primary btn-sm hidden sm:inline-flex">
                <x-icon name="calendar-check" /> <span class="whitespace-nowrap">Rendez-vous</span>
            </a>@endmodule
            <button type="button" class="btn btn-ghost btn-icon lg:hidden" data-menu-open aria-expanded="false" aria-controls="mobile-panel">
                <x-icon name="menu" class="[--icon-size:1.5rem]" /><span class="sr-only">Ouvrir le menu</span>
            </button>
        </div>
    </div>
</header>

{{-- Menu mobile plein écran --}}
<div id="mobile-panel" class="mobile-panel lg:hidden" role="dialog" aria-modal="true" aria-label="Menu" aria-hidden="true">
    <div class="container-site pb-6">
        <div class="flex h-[var(--nav-height)] items-center justify-between">
            <span class="text-xl font-extrabold text-strong">{{ $settings['site_name'] }}</span>
            <button type="button" class="btn btn-ghost btn-icon" data-menu-close>
                <x-icon name="x" class="[--icon-size:1.5rem]" /><span class="sr-only">Fermer le menu</span>
            </button>
        </div>

        <nav aria-label="Navigation mobile">
            <ul>
                <li><a href="{{ route('home') }}" class="mobile-link" @if(request()->routeIs('home')) aria-current="page" @endif>Accueil</a></li>
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="mobile-link" @if($item['current']) aria-current="page" @endif>
                            {{ $item['label'] }} <x-icon name="chevron-right" class="text-subtle" />
                        </a>
                        @if ($item['children'])
                            <ul class="flex flex-wrap gap-2 py-3">
                                @foreach ($item['children'] as $child)
                                    @continue($child['url'] === $item['url'])
                                    <li><a href="{{ $child['url'] }}" class="badge badge-primary no-underline">{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="mt-5 space-y-3">
            <p class="font-bold text-strong">Appeler un centre</p>
            @foreach ($navSites as $s)
                @if ($s->primaryPhone())
                    <a href="{{ tel_link($s->primaryPhone()) }}" class="btn btn-secondary w-full justify-between">
                        <span class="inline-flex items-center gap-2"><x-icon name="phone" /> {{ $s->city }}</span>
                        <span>{{ $s->primaryPhone() }}</span>
                    </a>
                @endif
            @endforeach
            @module('appointments')<a href="{{ route('appointments.create') }}" class="btn btn-primary w-full"><x-icon name="calendar-check" /> Prendre rendez-vous</a>@endmodule
            <p class="meta text-center">{{ $settings['appointment_note'] }}</p>
        </div>
    </div>
</div>
