<x-layouts.admin title="Tableau de bord" :subtitle="'Bonjour '.$user->name.'. Voici l’état du site aujourd’hui.'">
    <x-slot:actions>
        <a href="{{ route('admin.posts.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Nouvelle actualité</a>
        <a href="{{ route('admin.posts.create', ['type' => 'event']) }}" class="btn btn-secondary btn-sm"><x-icon name="calendar-days" /> Nouvel événement</a>
    </x-slot:actions>

    <section aria-label="Chiffres clés" class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <a href="{{ $stat['url'] }}" class="card card-link stat no-underline">
                <div>
                    <p class="stat-label">{{ $stat['label'] }}</p>
                    <p class="stat-value mt-0.5">{{ $stat['value'] }}</p>
                    @isset($stat['hint'])<p class="meta">{{ $stat['hint'] }}</p>@endisset
                </div>
                <span class="grid size-8 place-items-center rounded-md bg-primary-soft text-primary"><x-icon :name="$stat['icon']" /></span>
            </a>
        @endforeach
    </section>

    <div class="mt-3 grid grid-cols-1 gap-3 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
        <section class="card" aria-labelledby="latest-title">
            <div class="flex items-center justify-between border-b border-line px-3 py-2">
                <h2 id="latest-title" class="card-title">Dernières modifications</h2>
            </div>
            <ul class="divide-y divide-line">
                @forelse ($latest as $item)
                    @php
                        [$kind, $editUrl] = match (true) {
                            $item instanceof \App\Models\Post => [$item->isEvent() ? 'Événement' : 'Actualité', route('admin.posts.edit', $item)],
                            $item instanceof \App\Models\Page => ['Page', route('admin.pages.edit', $item)],
                            $item instanceof \App\Models\Service => [\App\Models\Service::KINDS[$item->kind]['singular'], route('admin.services.edit', $item)],
                            $item instanceof \App\Models\Video => ['Vidéo', route('admin.videos.edit', $item)],
                        };
                    @endphp
                    <li class="flex items-center gap-3 px-3 py-2">
                        <div class="min-w-0 flex-1">
                            <a href="{{ $editUrl }}" class="block truncate font-bold text-strong no-underline hover:underline">{{ $item->title }}</a>
                            <p class="meta">{{ $kind }}, modifié {{ $item->updated_at->diffForHumans() }}</p>
                        </div>
                        <x-admin.status-badge :model="$item" />
                    </li>
                @empty
                    <li class="px-3 py-6 text-center text-subtle">Aucun contenu pour le moment.</li>
                @endforelse
            </ul>
        </section>

        <div class="space-y-3">
            @if ($appointments->isNotEmpty())
                <section class="card" aria-labelledby="rdv-title">
                    <div class="card-header"><h2 id="rdv-title" class="card-title">Rendez-vous à traiter</h2><a href="{{ route('admin.appointments.index') }}" class="text-xs font-semibold">Tous</a></div>
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($appointments as $a)
                            <li class="flex items-center justify-between gap-2 px-3 py-1.5"><a href="{{ route('admin.appointments.show', $a) }}" class="truncate font-semibold">{{ $a->name }}</a><span class="meta shrink-0">{{ $a->preferred_date->format('d/m') }} · {{ $a->preferred_time }}</span><span class="badge {{ $a->statusBadge() }}">{{ $a->statusLabel() }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($integrations->isNotEmpty() || Gate::allows('integrations.manage'))
                @can('social.publish')
                <section class="card" aria-labelledby="int-title">
                    <div class="card-header"><h2 id="int-title" class="card-title">Réseaux sociaux</h2>
                        @if ($failedPublications)<a href="{{ route('admin.social.history', ['statut' => 'failed']) }}" class="badge badge-danger no-underline">{{ $failedPublications }} échec(s)</a>@endif</div>
                    @if ($integrations->isEmpty())
                        <p class="card-body text-sm text-subtle">Aucun compte connecté. <a href="{{ route('admin.integrations.create') }}">Connecter un réseau</a></p>
                    @else
                        <ul class="divide-y divide-line text-sm">
                            @foreach ($integrations as $i)
                                <li class="flex items-center gap-2 px-3 py-1.5">
                                    <span class="pf ch-{{ $i->platform }}"><x-icon :name="$i->connector()->icon()" /></span>
                                    <span class="min-w-0 flex-1 truncate">{{ $i->name }}</span>
                                    @if (! $i->is_active)<span class="badge">Désactivée</span>@else<span class="badge {{ $i->statusBadge() }}">{{ $i->statusLabel() }}</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($publications->isNotEmpty())
                        <p class="border-t border-line px-3 pt-2 text-xs font-semibold text-subtle">Dernières diffusions</p>
                        <ul class="px-3 pb-2 text-xs">
                            @foreach ($publications as $p)
                                <li class="flex items-center justify-between gap-2 py-0.5"><span class="truncate">{{ $p->integration_name }} — {{ $p->post?->title }}</span><span class="badge {{ $p->statusBadge() }}">{{ $p->statusLabel() }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
                @endcan
            @endif

            <section class="card card-body" aria-labelledby="quick-title">
                <h2 id="quick-title" class="card-title">Actions rapides</h2>
                <ul class="mt-2 grid grid-cols-2 gap-1.5 text-sm">
                    @foreach ([
                        ['Ajouter des photos', route('admin.albums.index'), 'images'],
                        ['Ajouter une vidéo', route('admin.videos.create'), 'monitor-play'],
                        ['Modifier le carrousel', route('admin.slides.index'), 'layers'],
                        ['Mettre à jour un centre', route('admin.sites.index'), 'map-pin'],
                    ] as [$label, $url, $icon])
                        <li><a href="{{ $url }}" class="flex items-center gap-2 rounded-md border border-line p-2 font-medium text-strong no-underline hover:border-primary hover:text-primary"><x-icon :name="$icon" class="text-primary [--icon-size:1.1rem]" /> {{ $label }}</a></li>
                    @endforeach
                </ul>
            </section>

            @if ($drafts->isNotEmpty())
                <section class="card card-body" aria-labelledby="drafts-title">
                    <h2 id="drafts-title" class="card-title">Brouillons à relire</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($drafts as $d)
                            @php $url = match (true) { $d instanceof \App\Models\Post => route('admin.posts.edit', $d), $d instanceof \App\Models\Page => route('admin.pages.edit', $d), $d instanceof \App\Models\Service => route('admin.services.edit', $d), default => route('admin.videos.edit', $d) }; @endphp
                            <li class="flex items-center gap-2"><x-icon name="pencil" class="text-subtle [--icon-size:0.95rem]" /><a href="{{ $url }}" class="truncate">{{ $d->title }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($unreadMessages !== null)
                <section class="card card-body" aria-labelledby="msg-title">
                    <div class="flex items-center justify-between"><h2 id="msg-title" class="card-title">Messages</h2>@if($unreadMessages)<span class="badge badge-danger">{{ $unreadMessages }} non lu(s)</span>@endif</div>
                    <ul class="mt-3 space-y-3 text-sm">
                        @forelse ($messages as $m)
                            <li><a href="{{ route('admin.messages.show', $m) }}" class="font-bold {{ $m->read_at ? 'text-body' : 'text-strong' }}">{{ $m->subject }}</a><p class="meta">{{ $m->name }}, {{ $m->site?->city }}, {{ $m->created_at->diffForHumans() }}</p></li>
                        @empty
                            <li class="text-subtle">Aucun message reçu.</li>
                        @endforelse
                    </ul>
                </section>
            @endif
        </div>
    </div>

    @if ($activity->isNotEmpty())
        <section class="card mt-3" aria-labelledby="act-title">
            <div class="flex items-center justify-between border-b border-line px-3 py-2">
                <h2 id="act-title" class="card-title">Activité récente</h2>
                <a href="{{ route('admin.audit.index') }}" class="text-sm font-medium">Journal complet</a>
            </div>
            <ul class="divide-y divide-line text-sm">
                @foreach ($activity as $log)
                    <li class="flex gap-3 px-3 py-2"><span class="w-32 shrink-0 text-subtle">{{ $log->created_at->diffForHumans() }}</span><span class="flex-1"><strong class="text-strong">{{ $log->user?->name ?? 'Système' }}</strong> : {{ $log->description }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.admin>
