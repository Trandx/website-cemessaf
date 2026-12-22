<x-layouts.admin :title="$page->exists ? 'Modifier la page' : 'Nouvelle page'" :breadcrumbs="['Pages institutionnelles' => route('admin.pages.index')]">
    <form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" enctype="multipart/form-data" novalidate>
        @csrf @if($page->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-4">
                <div class="card card-body space-y-3">
                    <x-admin.input name="title" label="Titre" :value="$page->title" required maxlength="180" />
                    <x-admin.textarea name="excerpt" label="Chapô" :value="$page->excerpt" rows="3" maxlength="500" :counter="true" hint="Résumé affiché en introduction et dans les listes." />
                    <x-admin.markdown name="body" label="Contenu" :value="$page->body" />
                </div>
                <x-admin.media :model="$page" />
                <x-admin.documents :model="$page" />
                <x-admin.seo :model="$page" />
            </div>
            <div class="space-y-4">
                <x-admin.publication :model="$page" />
                <x-admin.contact-profiles :model="$page" />
                <div class="card card-body space-y-3">
                    <x-admin.select name="section" label="Rubrique" :options="\App\Models\Page::SECTIONS" :value="$page->section" />
                    <x-admin.input name="sort_order" type="number" label="Ordre d’affichage" :value="$page->sort_order ?? 0" min="0" />
                    <x-admin.icon-select :value="$page->icon" />
                </div>
                <div class="card card-body"><x-admin.image name="cover" label="Image d’en-tête" :path="$page->cover_path" /></div>
            </div>
        </div>
        <x-admin.form-actions :cancel="route('admin.pages.index')" />
    </form>
</x-layouts.admin>
