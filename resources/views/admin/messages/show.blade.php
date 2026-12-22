<x-layouts.admin :title="$message->subject" :breadcrumbs="['Messages' => route('admin.messages.index')]">
    <x-slot:actions>
        <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re : '.$message->subject) }}" class="btn btn-primary btn-sm"><x-icon name="mail" /> Répondre par e-mail</a>
        <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Supprimer ce message ?" data-confirm-label="Supprimer">@csrf @method('DELETE')
            <button class="btn btn-ghost btn-sm text-danger"><x-icon name="trash-2" /> Supprimer</button></form>
    </x-slot:actions>
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <article class="card card-body"><p class="whitespace-pre-line">{{ $message->message }}</p></article>
        <aside class="card card-body space-y-3 text-sm">
            <p><span class="meta block">De</span><strong class="text-strong">{{ $message->name }}</strong></p>
            <p><span class="meta block">E-mail</span><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></p>
            @if ($message->phone)<p><span class="meta block">Téléphone</span><a href="{{ tel_link($message->phone) }}">{{ $message->phone }}</a></p>@endif
            <p><span class="meta block">Centre</span>{{ $message->site?->name ?? '—' }}</p>
            <p><span class="meta block">Reçu le</span>{{ $message->created_at->translatedFormat('j F Y à H\hi') }}</p>
        </aside>
    </div>
</x-layouts.admin>
