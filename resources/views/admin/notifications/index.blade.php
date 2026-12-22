<x-layouts.admin title="Notifications">
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="check-check" /> Tout marquer comme lu</button></form>
        <a href="{{ route('admin.profile.edit') }}#notifications" class="btn btn-ghost btn-sm"><x-icon name="settings" /> Préférences</a>
    </x-slot:actions>
    <nav class="tabs mb-3 w-fit" aria-label="Filtrer">
        <a href="{{ route('admin.notifications.index') }}" class="tab" @if(request('filtre') !== 'non-lues') aria-current="page" @endif>Toutes</a>
        <a href="{{ route('admin.notifications.index', ['filtre' => 'non-lues']) }}" class="tab" @if(request('filtre') === 'non-lues') aria-current="page" @endif>Non lues</a>
    </nav>
    <div class="card">
        <ul class="divide-y divide-line">
            @forelse ($notifications as $n)
                <li>
                    <form method="POST" action="{{ route('admin.notifications.read', $n->id) }}">@csrf
                        <button class="flex w-full gap-2.5 px-3 py-2 text-left hover:bg-muted {{ $n->read_at ? '' : 'bg-primary-soft/40' }}">
                            <x-icon :name="$n->data['icon'] ?? 'bell'" class="mt-0.5 {{ ['success' => 'text-success', 'danger' => 'text-danger', 'warning' => 'text-warning'][$n->data['level'] ?? ''] ?? 'text-primary' }}" />
                            <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-strong">{{ $n->data['title'] ?? '' }}</span><span class="block text-xs text-subtle">{{ $n->data['body'] ?? '' }}</span></span>
                            <span class="meta shrink-0">{{ $n->created_at->format('d/m/Y H:i') }}</span>
                            @unless ($n->read_at)<span class="dot dot-warning mt-1.5" aria-label="Non lue"></span>@endunless
                        </button>
                    </form>
                </li>
            @empty
                <li class="px-3 py-10 text-center text-sm text-subtle">Aucune notification.</li>
            @endforelse
        </ul>
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
</x-layouts.admin>
