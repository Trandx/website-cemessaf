@php $meta = \App\Models\Service::KINDS[$item->kind]; @endphp
<x-layouts.admin :title="$item->exists ? 'Modifier : '.$item->title : ($item->kind === 'service' ? 'Nouveau service' : 'Nouvelle activité')" :breadcrumbs="[$meta['label'] => route('admin.services.index', ['kind' => $item->kind])]">
    <form method="POST" action="{{ $item->exists ? route('admin.services.update', $item) : route('admin.services.store') }}" enctype="multipart/form-data" novalidate>
        @csrf @if($item->exists) @method('PUT') @endif
        <input type="hidden" name="kind" value="{{ $item->kind }}">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-4">
                <div class="card card-body space-y-3">
                    <x-admin.input name="title" label="Titre" :value="$item->title" required maxlength="180" />
                    <x-admin.textarea name="summary" label="Résumé" :value="$item->summary" rows="3" required maxlength="500" :counter="true" hint="Affiché dans les listes et en introduction." />
                    <x-admin.markdown name="body" label="Description" :value="$item->body" />
                    <x-admin.markdown name="extra_info" label="Informations complémentaires" :value="$item->extra_info" rows="5" hint="Encadré latéral : modalités, tarifs, préparation de la visite…" />
                </div>
                <x-admin.documents :model="$item" />
                <x-admin.seo :model="$item" />
            </div>
            <div class="space-y-4">
                <x-admin.publication :model="$item" />
                <x-admin.contact-profiles :model="$item" />
                <fieldset class="card card-body">
                    <legend class="sr-only">Implantations</legend>
                    <p class="field-label">Disponible dans les centres</p>
                    @php $selected = old('sites', $item->exists ? $item->sites->pluck('id')->all() : []); @endphp
                    @foreach ($sites as $s)
                        <label class="mt-2 flex items-center gap-3"><input type="checkbox" name="sites[]" value="{{ $s->id }}" class="checkbox" @checked(in_array($s->id, $selected))> {{ $s->name }}</label>
                    @endforeach
                </fieldset>
                <div class="card card-body space-y-3">
                    <x-admin.checkbox name="is_featured" label="Mettre en avant sur l’accueil" :checked="$item->is_featured" />
                    <x-admin.input name="sort_order" type="number" label="Ordre d’affichage" :value="$item->sort_order ?? 0" min="0" />
                    <x-admin.icon-select :value="$item->icon" />
                </div>
                <div class="card card-body"><x-admin.image name="cover" label="Image" :path="$item->cover_path" /></div>
            </div>
        </div>
        <x-admin.form-actions :cancel="route('admin.services.index', ['kind' => $item->kind])" />
    </form>
</x-layouts.admin>
