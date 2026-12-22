<x-layouts.admin title="Pages institutionnelles" subtitle="Présentation, vision et missions, organisation, équipe, informations légales.">
    <x-slot:actions><a href="{{ route('admin.pages.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Nouvelle page</a></x-slot:actions>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Titre</th><th>Rubrique</th><th>Statut</th><th>Mise à jour</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($pages as $page)
                    <tr>
                        <td><div class="flex items-center gap-3"><x-icon :name="$page->icon ?: 'file-text'" class="text-primary" /><a href="{{ route('admin.pages.edit', $page) }}" class="font-bold text-strong no-underline hover:underline">{{ $page->title }}</a></div></td>
                        <td>{{ \App\Models\Page::SECTIONS[$page->section] ?? $page->section }}</td>
                        <td><x-admin.status-badge :model="$page" /></td>
                        <td class="whitespace-nowrap text-subtle">{{ $page->updated_at->translatedFormat('j M Y') }}</td>
                        <td><x-admin.row-actions :model="$page" :edit="route('admin.pages.edit', $page)" type="pages" :view="$page->section === 'institution' ? route('institution.show', $page) : route('information.show', $page)">
                            <x-admin.delete-form :action="route('admin.pages.destroy', $page)" :label="'la page « '.$page->title.' »'" /></x-admin.row-actions></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $pages->links() }}
</x-layouts.admin>
