@php $locations = config('navigation.locations'); $topLevel = $items; $all = $items->concat($items->flatMap->children); @endphp
<x-layouts.admin title="Navigation" subtitle="Menus du site public. Glissez les liens, imbriquez-les sur deux niveaux, masquez-les ou ajoutez-en." :breadcrumbs="['Site web' => route('admin.settings.hub', ['espace' => 'site'])]">
    <x-slot:actions>
        <a href="{{ route('home') }}" target="_blank" class="btn btn-secondary btn-sm"><x-icon name="external-link" /> Voir le site</a>
        <form method="POST" action="{{ route('admin.site.navigation.store') }}">@csrf<input type="hidden" name="location" value="{{ $location }}">
            <button class="btn btn-secondary btn-sm"><x-icon name="plus" /> Ajouter un lien</button></form>
    </x-slot:actions>

    <nav class="tabs mb-3 w-fit" aria-label="Menus">
        @foreach ($locations as $key => $label)
            <a href="{{ route('admin.site.navigation.edit', ['menu' => $key]) }}" class="tab" @if($location === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($errors->any())<p class="alert alert-danger mb-3 text-sm"><x-icon name="circle-alert" /> Certains liens contiennent des erreurs : leurs réglages sont ouverts ci-dessous.</p>@endif

    <form method="POST" action="{{ route('admin.site.navigation.update') }}" novalidate data-ajax-form>
        @csrf @method('PUT')
        <input type="hidden" name="location" value="{{ $location }}">
        <p class="sr-only" aria-live="polite" data-sortable-status></p>
        <ol class="space-y-1.5" data-sortable aria-label="{{ $locations[$location] }}">
            @forelse ($items as $item)
                @include('admin.site._menu-item', ['item' => $item, 'index' => $loop->index, 'depth' => 0, 'topLevel' => $topLevel, 'pages' => $pages])
            @empty
                <li class="card card-body text-center text-sm text-subtle">Menu vide : ajoutez un lien ou rétablissez le menu par défaut.</li>
            @endforelse
        </ol>
        <p class="field-hint mt-2">« Emplacement » place un lien dans le sous-menu d’un autre (deux niveaux au maximum). Les pages de contenu non publiées et les liens masqués n’apparaissent pas sur le site.</p>
        <x-admin.form-actions :cancel="route('admin.site.navigation.edit', ['menu' => $location])" label="Enregistrer le menu" />
    </form>

    @foreach ($all as $it)
        <form method="POST" action="{{ route('admin.site.navigation.destroy', $it) }}" id="delete-menu-{{ $it->id }}" data-confirm="Supprimer le lien « {{ $it->label }} »{{ $it->children->isNotEmpty() ? ' et son sous-menu' : '' }} ?" data-confirm-label="Supprimer">@csrf @method('DELETE')</form>
    @endforeach
    <form method="POST" action="{{ route('admin.site.navigation.reset') }}" class="mt-2" data-confirm="Rétablir le menu « {{ $locations[$location] }} » par défaut ? Les liens ajoutés seront supprimés." data-confirm-label="Rétablir">@csrf
        <input type="hidden" name="location" value="{{ $location }}">
        <button class="btn btn-ghost btn-sm"><x-icon name="rotate-ccw" /> Rétablir le menu par défaut</button>
    </form>
</x-layouts.admin>
