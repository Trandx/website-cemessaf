<x-layouts.admin title="Catégories" subtitle="Classement des actualités et des événements.">
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>Nom</th><th>Publications</th><th>Ordre</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($categories as $cat)
                        <tr>
                            <td colspan="3">
                                <form method="POST" action="{{ route('admin.categories.update', $cat) }}" class="flex flex-wrap items-center gap-3">@csrf @method('PUT')
                                    <label class="sr-only" for="cat-{{ $cat->id }}">Nom</label>
                                    <input id="cat-{{ $cat->id }}" name="name" value="{{ $cat->name }}" class="field min-h-10 max-w-64 py-1.5" @cannot('update', $cat) disabled @endcannot>
                                    <span class="w-24 text-subtle">{{ $cat->posts_count }}</span>
                                    <input name="sort_order" type="number" value="{{ $cat->sort_order }}" class="field min-h-10 w-20 py-1.5" aria-label="Ordre" @cannot('update', $cat) disabled @endcannot>
                                    @can('update', $cat)<button class="btn btn-ghost btn-sm">Enregistrer</button>@endcan
                                </form>
                            </td>
                            <td>@can('delete', $cat)<x-admin.delete-form :action="route('admin.categories.destroy', $cat)" :label="'la catégorie « '.$cat->name.' » (les publications sont conservées)'" />@endcan</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-subtle">Aucune catégorie.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @can('manage-structure')
            <form method="POST" action="{{ route('admin.categories.store') }}" class="card card-body space-y-4">@csrf
                <h2 class="text-h4">Nouvelle catégorie</h2>
                <x-admin.input name="name" label="Nom" required maxlength="80" />
                <x-admin.input name="sort_order" type="number" label="Ordre" value="0" min="0" />
                <button class="btn btn-primary btn-sm w-full"><x-icon name="plus" /> Ajouter</button>
            </form>
        @endcan
    </div>
</x-layouts.admin>
