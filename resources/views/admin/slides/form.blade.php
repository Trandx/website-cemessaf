<x-layouts.admin :title="$slide->exists ? 'Modifier l’élément' : 'Nouvel élément de carrousel'" :breadcrumbs="['Carrousels' => route('admin.slides.index')]">
    <form method="POST" action="{{ $slide->exists ? route('admin.slides.update', $slide) : route('admin.slides.store') }}" enctype="multipart/form-data" novalidate>
        @csrf @if($slide->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-4">
                <div class="card card-body space-y-3">
                    <x-admin.select name="placement" label="Carrousel" :options="\App\Models\Slide::PLACEMENTS" :value="$slide->placement" />
                    <x-admin.input name="title" label="Titre" :value="$slide->title" required maxlength="120" />
                    <x-admin.textarea name="subtitle" label="Texte" :value="$slide->subtitle" rows="3" maxlength="300" :counter="true" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-admin.input name="cta_label" label="Texte du bouton" :value="$slide->cta_label" maxlength="60" hint="Par exemple : Voir nos services" />
                        <x-admin.input name="cta_url" label="Lien du bouton" :value="$slide->cta_url" maxlength="255" hint="/services, /contact… ou https://…" />
                    </div>
                </div>
                <div class="card card-body grid gap-5 sm:grid-cols-3">
                    <x-admin.input name="starts_at" type="datetime-local" label="Diffuser à partir du" :value="$slide->starts_at?->format('Y-m-d\TH:i')" />
                    <x-admin.input name="ends_at" type="datetime-local" label="Jusqu’au" :value="$slide->ends_at?->format('Y-m-d\TH:i')" />
                    <x-admin.input name="sort_order" type="number" label="Position" :value="$slide->sort_order ?? 0" min="0" />
                </div>
            </div>
            <div class="space-y-4">
                <x-admin.publication :model="$slide" />
                <div class="card card-body space-y-4">
                    <x-admin.image name="image" label="Image" :path="$slide->image_path" :removable="false" :required="! $slide->exists" hint="Format paysage conseillé (1600 × 1000 px). JPEG, PNG ou WebP, 8 Mo maximum." />
                    <x-admin.input name="image_alt" label="Description de l’image" :value="$slide->image_alt" maxlength="180" />
                </div>
            </div>
        </div>
        <x-admin.form-actions :cancel="route('admin.slides.index')" />
    </form>
</x-layouts.admin>
