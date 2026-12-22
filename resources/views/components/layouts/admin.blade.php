@props(['title', 'subtitle' => null, 'breadcrumbs' => []])
@php
    $u = auth()->user();
    $unread = $u->unreadNotifications()->count();
    $latestNotifications = $u->notifications()->limit(6)->get();
    $pendingAppointments = Gate::allows('appointments.manage') ? \App\Models\Appointment::query()->open()->count() : 0;
    $failedSocial = Gate::allows('social.publish') ? \App\Models\SocialPublication::query()->where('status', 'failed')->count() : 0;
    $unreadMessages = Gate::allows('messages.manage') ? \App\Models\ContactMessage::query()->unread()->count() : 0;
    $postType = optional(request()->route('post'))->type ?? request('type');
    $serviceKind = optional(request()->route('service'))->kind ?? request('kind');
    $groups = [
        null => [
            ['Tableau de bord', route('admin.dashboard'), 'layout-dashboard', request()->routeIs('admin.dashboard'), true, null],
        ],
        'Contenus' => [
            ['Page d’accueil', route('admin.home.edit'), 'house', request()->routeIs('admin.home.*'), Gate::allows('structure.manage'), null],
            ['Pages', route('admin.pages.index'), 'file-text', request()->routeIs('admin.pages.*'), true, null],
            ['Actualités', route('admin.posts.index'), 'newspaper', request()->routeIs('admin.posts.*') && $postType !== 'event', true, null],
            ['Événements', route('admin.posts.index', ['type' => 'event']), 'calendar-days', request()->routeIs('admin.posts.*') && $postType === 'event', true, null],
            ['Services', route('admin.services.index'), 'stethoscope', request()->routeIs('admin.services.*') && $serviceKind !== 'activity', true, null],
            ['Activités', route('admin.services.index', ['kind' => 'activity']), 'heart-pulse', request()->routeIs('admin.services.*') && $serviceKind === 'activity', true, null],
            ['Catégories', route('admin.categories.index'), 'tags', request()->routeIs('admin.categories.*'), true, null],
        ],
        'Médias' => [
            ['Galerie photo', route('admin.albums.index'), 'images', request()->routeIs('admin.albums.*'), true, null],
            ['Vidéos', route('admin.videos.index'), 'monitor-play', request()->routeIs('admin.videos.*'), true, null],
            ['Carrousels', route('admin.slides.index'), 'layers', request()->routeIs('admin.slides.*'), true, null],
        ],
        'Communication' => [
            ['Rendez-vous', route('admin.appointments.index'), 'calendar-check', request()->routeIs('admin.appointments.*'), Gate::allows('appointments.manage'), $pendingAppointments ?: null],
            ['Diffusions sociales', route('admin.social.history'), 'megaphone', request()->routeIs('admin.social.*'), Gate::allows('social.publish'), $failedSocial ? ['danger', $failedSocial] : null],
            ['Messages', route('admin.messages.index'), 'inbox', request()->routeIs('admin.messages.*'), Gate::allows('messages.manage'), $unreadMessages ?: null],
        ],
        'Administration' => [
            ['Implantations', route('admin.sites.index'), 'map-pin', request()->routeIs('admin.sites.*'), true, null],
            ['Paramètres', route('admin.settings.hub'), 'settings', request()->routeIs('admin.settings.*', 'admin.integrations.*', 'admin.contacts.*', 'admin.customization.*', 'admin.appointment-settings.*', 'admin.notification-settings.*', 'admin.permissions.*'), true, null],
            ['Utilisateurs', route('admin.users.index'), 'users', request()->routeIs('admin.users.*'), Gate::allows('viewAny', \App\Models\User::class), null],
            ['Journal d’activité', route('admin.audit.index'), 'scroll-text', request()->routeIs('admin.audit.*'), Gate::allows('audit.view'), null],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} | Web-X</title>
    <link rel="icon" href="{{ asset('brand/webx-favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    <script nonce="{{ Vite::cspNonce() }}">try{if(sessionStorage.getItem('wx-admin-splash'))document.documentElement.classList.add('wx-splash-seen')}catch(e){}</script>
    <style nonce="{{ Vite::cspNonce() }}">.wx-splash-seen .wx-splash{display:none}</style>
</head>
<body class="wx bg-muted">
    <x-webx.splash />
    <a class="skip-link" href="#contenu">Aller au contenu</a>
    <div class="lg:grid lg:min-h-screen lg:grid-cols-[14.5rem_minmax(0,1fr)]">
        <aside id="admin-sidebar" class="wx-sidebar fixed inset-y-0 left-0 z-50 w-64 -translate-x-full overflow-y-auto px-2.5 py-3 transition-transform data-[open]:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:w-auto lg:translate-x-0" aria-label="Menu d’administration">
            <div class="mb-4 flex items-center justify-between px-1.5">
                <a href="{{ route('admin.dashboard') }}" class="block" aria-label="Web-X, tableau de bord"><img src="{{ asset('brand/webx-logo-dark.svg') }}" alt="Web-X" class="h-7 w-auto"></a>
                <button type="button" class="btn btn-icon btn-sm text-white lg:hidden" data-sidebar-toggle aria-label="Fermer le menu"><x-icon name="x" /></button>
            </div>
            <a href="{{ route('home') }}" target="_blank" class="mb-4 flex items-center gap-2 rounded-md border border-line-inverse px-2 py-1.5 text-xs text-on-inverse-muted no-underline hover:text-white">
                <span class="dot dot-success" aria-hidden="true"></span><span class="min-w-0 flex-1 truncate">{{ \App\Support\Settings::get('site_name') }}</span><x-icon name="external-link" class="[--icon-size:0.8rem]" />
            </a>
            <nav class="space-y-3">
                @foreach ($groups as $label => $items)
                    @php $visible = array_filter($items, fn ($i) => $i[4]); @endphp
                    @if ($visible)
                        <div>
                            @if ($label)<p class="mb-1 px-2 text-xs font-semibold text-on-inverse-muted">{{ $label }}</p>@endif
                            <ul class="space-y-px">
                                @foreach ($visible as [$text, $url, $icon, $active, $show, $badge])
                                    <li>
                                        <a href="{{ $url }}" class="admin-nav-link" @if($active) aria-current="page" @endif>
                                            <x-icon :name="$icon" /> <span class="flex-1">{{ $text }}</span>
                                            @if (is_array($badge))<span class="badge badge-danger">{{ $badge[1] }}</span>@elseif ($badge)<span class="badge badge-warning">{{ $badge }}</span>@endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </nav>
        </aside>

        <div class="min-w-0">
            <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-page/95 px-3 backdrop-blur sm:px-5">
                <button type="button" class="btn btn-ghost btn-icon btn-sm lg:hidden" data-sidebar-toggle aria-expanded="false" aria-controls="admin-sidebar"><x-icon name="panel-left" /><span class="sr-only">Ouvrir le menu</span></button>
                @if ($breadcrumbs)
                    <nav aria-label="Fil d’Ariane" class="hidden min-w-0 truncate text-sm text-subtle sm:block">
                        @foreach ($breadcrumbs as $label => $url)<a href="{{ $url }}" class="link-quiet">{{ $label }}</a> <span aria-hidden="true">/</span> @endforeach
                        <span class="text-strong">{{ \Illuminate\Support\Str::limit($title, 50) }}</span>
                    </nav>
                @endif
                <div class="ml-auto flex items-center gap-1">
                    {{-- Notifications internes --}}
                    <div class="relative" data-dropdown>
                        <button type="button" class="btn btn-ghost btn-icon btn-sm relative" data-dropdown-button aria-expanded="false" aria-label="Notifications ({{ $unread }} non lue(s))">
                            <x-icon :name="$unread ? 'bell-ring' : 'bell'" />
                            @if ($unread)<span class="absolute -right-0.5 -top-0.5 grid min-w-4 place-items-center rounded-pill bg-danger px-1 text-[0.625rem] font-bold leading-4 text-white">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                        </button>
                        <div class="card absolute right-0 top-full z-50 mt-1 w-80 overflow-hidden shadow-lg" data-dropdown-menu hidden>
                            <div class="card-header"><span class="card-title">Notifications</span>
                                @if ($unread)<form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf<button class="text-xs font-semibold text-primary">Tout marquer comme lu</button></form>@endif</div>
                            <ul class="max-h-96 divide-y divide-line overflow-y-auto">
                                @forelse ($latestNotifications as $n)
                                    <li>
                                        <form method="POST" action="{{ route('admin.notifications.read', $n->id) }}">@csrf
                                            <button class="flex w-full gap-2 px-3 py-2 text-left hover:bg-muted {{ $n->read_at ? '' : 'bg-primary-soft/40' }}">
                                                <x-icon :name="$n->data['icon'] ?? 'bell'" class="mt-0.5 {{ ['success' => 'text-success', 'danger' => 'text-danger', 'warning' => 'text-warning'][$n->data['level'] ?? ''] ?? 'text-primary' }}" />
                                                <span class="min-w-0"><span class="block text-sm font-semibold text-strong">{{ $n->data['title'] ?? '' }}</span><span class="line-clamp-2 block text-xs text-subtle">{{ $n->data['body'] ?? '' }}</span><span class="meta">{{ $n->created_at->diffForHumans() }}</span></span>
                                            </button>
                                        </form>
                                    </li>
                                @empty
                                    <li class="px-3 py-6 text-center text-sm text-subtle">Aucune notification.</li>
                                @endforelse
                            </ul>
                            <a href="{{ route('admin.notifications.index') }}" class="block border-t border-line px-3 py-2 text-center text-xs font-semibold no-underline">Voir toutes les notifications</a>
                        </div>
                    </div>
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 rounded-pill py-0.5 pl-0.5 pr-2 no-underline hover:bg-muted">
                        <span class="grid size-7 place-items-center rounded-full bg-primary text-xs font-bold text-on-primary">{{ $u->initials() }}</span>
                        <span class="hidden text-xs leading-tight sm:block"><span class="block font-bold text-strong">{{ $u->name }}</span><span class="block text-subtle">{{ $u->role->label() }}</span></span>
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}">@csrf
                        <button class="btn btn-ghost btn-icon btn-sm" title="Se déconnecter"><x-icon name="log-out" /><span class="sr-only">Se déconnecter</span></button>
                    </form>
                </div>
            </header>

            <main id="contenu" tabindex="-1" class="px-3 py-4 sm:px-5">
                <div class="mx-auto max-w-7xl">
                    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h1 class="truncate text-xl">{{ $title }}</h1>
                            @if ($subtitle)<p class="text-sm text-subtle">{{ $subtitle }}</p>@endif
                        </div>
                        @isset($actions)<div class="flex flex-wrap gap-1.5">{{ $actions }}</div>@endisset
                    </div>
                    <x-admin.flash />
                    {{ $slot }}
                    @stack('after-form')
                </div>
            </main>
        </div>
    </div>

    <dialog id="confirm-dialog" class="modal" aria-labelledby="confirm-title">
        <div class="modal-body">
            <div class="flex gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-danger-soft text-danger"><x-icon name="triangle-alert" /></span>
                <div><h2 id="confirm-title" class="text-base">Confirmer l’action</h2><p class="mt-1 text-sm text-subtle" data-confirm-message></p></div>
            </div>
            <div class="mt-4 flex justify-end gap-2">
                <button type="button" class="btn btn-ghost btn-sm" data-confirm-cancel autofocus>Annuler</button>
                <button type="button" class="btn btn-danger btn-sm" data-confirm-accept>Confirmer</button>
            </div>
        </div>
    </dialog>
</body>
</html>
