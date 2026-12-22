@php $meta = \App\Models\Service::KINDS[$kind]; @endphp
<x-layouts.admin :title="$meta['label']" :subtitle="$kind === 'service' ? 'Spécialités et prestations présentées sur le site.' : 'Activités et réalisations du CEMESSAF.'">
    <x-slot:actions><a href="{{ route('admin.services.create', ['kind' => $kind]) }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> {{ $kind === 'service' ? 'Nouveau service' : 'Nouvelle activité' }}</a></x-slot:actions>
    @if ($items->isEmpty())
        <x-empty-state icon="heart-pulse" :title="'Aucun élément pour le moment'" :action="route('admin.services.create', ['kind' => $kind])" action-label="Créer le premier">Les éléments créés ici apparaissent dans la rubrique « {{ $meta['label'] }} » du site.</x-empty-state>
    @else
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>Titre</th><th>Implantations</th><th>Statut</th><th>Ordre</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td><div class="flex items-center gap-3">
                                <x-picture :path="$item->cover_path" size="sm" class="size-12 shrink-0 rounded-md" />
                                <div><a href="{{ route('admin.services.edit', $item) }}" class="font-bold text-strong no-underline hover:underline">{{ $item->title }}</a>
                                    @if($item->is_featured)<span class="badge badge-primary ml-1"><x-icon name="star" /> Mis en avant</span>@endif
                                    <p class="meta line-clamp-1">{{ $item->summary }}</p></div></div></td>
                            <td>{{ $item->sites->pluck('city')->join(', ') ?: '—' }}</td>
                            <td><x-admin.status-badge :model="$item" /></td>
                            <td class="tabular-nums">{{ $item->sort_order }}</td>
                            <td><x-admin.row-actions :model="$item" :edit="route('admin.services.edit', $item)" type="services" :view="$item->publicUrl()">
                                <x-admin.delete-form :action="route('admin.services.destroy', $item)" :label="'« '.$item->title.' »'" /></x-admin.row-actions></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $items->links() }}
    @endif
</x-layouts.admin>
