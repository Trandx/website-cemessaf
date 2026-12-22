@php $meta = \App\Models\Post::TYPES[$type]; @endphp
<x-layouts.admin :title="$meta['label']" :subtitle="$type === 'news' ? 'Articles publiés dans la rubrique Actualités.' : 'Événements annoncés dans l’agenda du site.'">
    <x-slot:actions><a href="{{ route('admin.posts.create', ['type' => $type]) }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> {{ $type === 'news' ? 'Nouvelle actualité' : 'Nouvel événement' }}</a></x-slot:actions>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3" role="search">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="min-w-56 flex-1"><label for="q" class="sr-only">Rechercher</label><input id="q" name="q" value="{{ request('q') }}" class="field" placeholder="Rechercher un titre…"></div>
        <select name="statut" class="field w-auto" aria-label="Statut"><option value="">Tous les statuts</option><option value="published" @selected($status === 'published')>En ligne</option><option value="draft" @selected($status === 'draft')>Brouillons</option></select>
        <select name="categorie" class="field w-auto" aria-label="Catégorie"><option value="">Toutes les catégories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('categorie') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <button class="btn btn-secondary btn-sm"><x-icon name="search" /> Filtrer</button>
    </form>

    @if ($posts->isEmpty())
        <x-empty-state :icon="$type === 'news' ? 'newspaper' : 'calendar-days'" title="Aucun résultat" :action="route('admin.posts.create', ['type' => $type])" :action-label="$type === 'news' ? 'Rédiger une actualité' : 'Créer un événement'">Modifiez les filtres ou créez une nouvelle publication.</x-empty-state>
    @else
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>Titre</th><th>Catégorie</th><th>{{ $type === 'event' ? 'Date de l’événement' : 'Publication' }}</th><th>Statut</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($posts as $post)
                        <tr>
                            <td><div class="flex items-center gap-3">
                                <x-picture :path="$post->cover_path" size="sm" class="size-12 shrink-0 rounded-md" />
                                <div><a href="{{ route('admin.posts.edit', $post) }}" class="font-bold text-strong no-underline hover:underline">{{ $post->title }}</a>
                                    <p class="meta">{{ $post->author?->name ?? '—' }}@if($post->site), {{ $post->site->city }}@endif</p></div></div></td>
                            <td>{{ $post->category?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap">{{ ($type === 'event' ? $post->event_starts_at : $post->published_at)?->translatedFormat('j M Y') ?? '—' }}</td>
                            <td><x-admin.status-badge :model="$post" /></td>
                            <td><x-admin.row-actions :model="$post" :edit="route('admin.posts.edit', $post)" type="posts" :view="$post->publicUrl()">
                                <x-admin.delete-form :action="route('admin.posts.destroy', $post)" :label="'« '.$post->title.' »'" /></x-admin.row-actions></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $posts->links() }}
    @endif
</x-layouts.admin>
