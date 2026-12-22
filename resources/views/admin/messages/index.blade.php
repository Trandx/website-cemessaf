<x-layouts.admin title="Messages" subtitle="Messages reçus par le formulaire de contact. Chaque message est aussi envoyé par e-mail au centre concerné.">
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select name="centre" class="field w-auto" aria-label="Centre"><option value="">Tous les centres</option>@foreach ($sites as $s)<option value="{{ $s->id }}" @selected(request('centre') == $s->id)>{{ $s->city }}</option>@endforeach</select>
        <select name="filtre" class="field w-auto" aria-label="Filtre"><option value="">Tous les messages</option><option value="non-lus" @selected(request('filtre') === 'non-lus')>Non lus</option></select>
        <button class="btn btn-secondary btn-sm">Filtrer</button>
    </form>
    @if ($messages->isEmpty())
        <x-empty-state icon="inbox" title="Aucun message">Les messages envoyés depuis la page Contact apparaîtront ici.</x-empty-state>
    @else
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>Objet</th><th>Expéditeur</th><th>Centre</th><th>Reçu</th></tr></thead>
                <tbody>
                    @foreach ($messages as $m)
                        <tr>
                            <td><a href="{{ route('admin.messages.show', $m) }}" class="no-underline hover:underline {{ $m->read_at ? 'text-body' : 'font-bold text-strong' }}">@unless($m->read_at)<span class="mr-2 inline-block size-2 rounded-full bg-accent align-middle" aria-hidden="true"></span><span class="sr-only">Non lu : </span>@endunless{{ $m->subject }}</a></td>
                            <td>{{ $m->name }}<span class="meta block">{{ $m->email }}</span></td>
                            <td>{{ $m->site?->city ?? '—' }}</td>
                            <td class="whitespace-nowrap text-subtle">{{ $m->created_at->translatedFormat('j M Y, H\hi') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $messages->links() }}
    @endif
</x-layouts.admin>
