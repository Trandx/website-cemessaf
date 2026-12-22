<x-layouts.admin title="Journal d’activité" subtitle="Traçabilité des actions d’administration et des événements de sécurité. Les entrées ne sont pas modifiables.">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select name="filtre" class="field w-auto" aria-label="Type"><option value="">Toutes les entrées</option><option value="contenus" @selected($filter === 'contenus')>Contenus</option><option value="securite" @selected($filter === 'securite')>Connexions et sécurité</option></select>
        <select name="utilisateur" class="field w-auto" aria-label="Utilisateur"><option value="">Tous les utilisateurs</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('utilisateur') == $u->id)>{{ $u->name }}</option>@endforeach</select>
        <button class="btn btn-secondary btn-sm">Filtrer</button>
    </form>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Description</th><th>Adresse IP</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-subtle">{{ $log->created_at->translatedFormat('j M Y, H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Visiteur / système' }}</td>
                        <td><span class="badge {{ str_starts_with($log->action, 'security.') ? 'badge-danger' : (str_starts_with($log->action, 'auth.') ? 'badge-primary' : '') }}">{{ $log->action }}</span></td>
                        <td>{{ $log->description }}</td>
                        <td class="text-subtle tabular-nums">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-subtle">Aucune entrée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</x-layouts.admin>
