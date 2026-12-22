<x-layouts.admin title="Rendez-vous" subtitle="Demandes reçues via le formulaire du site.">
    <x-slot:actions>@can('settings.manage')<a href="{{ route('admin.appointment-settings.edit') }}" class="btn btn-secondary btn-sm"><x-icon name="settings" /> Paramètres</a>@endcan</x-slot:actions>
    <nav class="tabs mb-2 w-fit max-w-full" aria-label="Filtrer par statut">
        <a href="{{ route('admin.appointments.index', request()->except('statut', 'page')) }}" class="tab" @if(! $status) aria-current="page" @endif>Tous <span class="meta">{{ $counts->sum() }}</span></a>
        @foreach (\App\Models\Appointment::STATUSES as $key => [$label])
            <a href="{{ route('admin.appointments.index', ['statut' => $key] + request()->except('statut', 'page')) }}" class="tab" @if($status === $key) aria-current="page" @endif>{{ $label }} <span class="meta">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
    </nav>
    <form method="GET" class="card card-body mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_12rem_9rem_9rem_auto] lg:items-end" role="search">
        @if($status)<input type="hidden" name="statut" value="{{ $status }}">@endif
        <div><label for="q" class="field-label">Rechercher</label><input id="q" name="q" type="search" value="{{ request('q') }}" class="field" placeholder="Nom, e-mail, téléphone, référence"></div>
        <div><label for="profil" class="field-label">Centre</label>
            <select id="profil" name="profil" class="field"><option value="">Tous</option>@foreach ($profiles as $p)<option value="{{ $p->id }}" @selected(request('profil') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div><label for="du" class="field-label">Du</label><input id="du" name="du" type="date" value="{{ request('du') }}" class="field"></div>
        <div><label for="au" class="field-label">Au</label><input id="au" name="au" type="date" value="{{ request('au') }}" class="field"></div>
        <div class="flex gap-1"><button class="btn btn-secondary"><x-icon name="search" /> Filtrer</button>@if(request()->hasAny(['q', 'profil', 'du', 'au']))<a href="{{ route('admin.appointments.index', array_filter(['statut' => $status])) }}" class="btn btn-ghost">Effacer</a>@endif</div>
    </form>
    <div class="card overflow-hidden">
        @if ($appointments->isEmpty())
            <div class="px-4 py-10 text-center"><x-icon name="calendar-check" class="block mx-auto text-subtle [--icon-size:1.5rem]" /><p class="mt-2 text-sm text-subtle">Aucune demande de rendez-vous{{ request()->hasAny(['q', 'profil', 'du', 'au', 'statut']) ? ' pour ces critères' : '' }}.</p></div>
        @else
            <table class="table table-stack">
                <thead><tr><th>Référence</th><th>Demandeur</th><th>Motif</th><th>Date</th><th>Statut</th><th><span class="sr-only">Ouvrir</span></th></tr></thead>
                <tbody>
                @foreach ($appointments as $a)
                    <tr>
                        <td data-label="Référence" class="font-mono text-xs">{{ $a->reference }}</td>
                        <td data-label="Demandeur"><a href="{{ route('admin.appointments.show', $a) }}" class="font-semibold">{{ $a->name }}</a><span class="block text-xs text-subtle">{{ $a->phone }}</span></td>
                        <td data-label="Motif" class="text-xs">{{ $a->reason }}@if($a->profile)<span class="block text-subtle">{{ $a->profile->name }}</span>@endif</td>
                        <td data-label="Date" class="text-xs">{{ ($a->scheduled_date ?? $a->preferred_date)->format('d/m/Y') }} · {{ $a->scheduled_time ?? $a->preferred_time }}@if($a->scheduled_date && $a->scheduled_date != $a->preferred_date)<span class="block text-subtle">souhaitée : {{ $a->preferred_date->format('d/m') }}</span>@endif</td>
                        <td data-label="Statut"><span class="badge {{ $a->statusBadge() }}"><x-icon :name="$a->statusIcon()" /> {{ $a->statusLabel() }}</span></td>
                        <td class="text-right"><a href="{{ route('admin.appointments.show', $a) }}" class="btn btn-ghost btn-sm">Traiter <x-icon name="chevron-right" /></a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="mt-3">{{ $appointments->links() }}</div>
</x-layouts.admin>
