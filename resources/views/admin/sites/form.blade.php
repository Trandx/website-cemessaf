<x-layouts.admin :title="$site->exists ? 'Modifier : '.$site->name : 'Nouvelle implantation'" :breadcrumbs="['Implantations' => route('admin.sites.index')]">
    <form method="POST" action="{{ $site->exists ? route('admin.sites.update', $site) : route('admin.sites.store') }}" enctype="multipart/form-data" novalidate>
        @csrf @if($site->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-4">
                <div class="card card-body grid gap-5 sm:grid-cols-2">
                    <x-admin.input name="name" label="Nom" :value="$site->name" required class="sm:col-span-2" />
                    <x-admin.input name="city" label="Ville" :value="$site->city" required />
                    <x-admin.input name="neighborhood" label="Quartier" :value="$site->neighborhood" />
                    <x-admin.input name="address" label="Adresse" :value="$site->address" required class="sm:col-span-2" />
                    <x-admin.input name="address_details" label="Précisions d’accès" :value="$site->address_details" class="sm:col-span-2" hint="Étage, repère, point de rencontre…" />
                    <x-admin.textarea name="summary" label="Présentation courte" :value="$site->summary" rows="2" maxlength="500" class="sm:col-span-2" />
                </div>
                <div class="card card-body"><x-admin.markdown name="description" label="Présentation détaillée" :value="$site->description" rows="8" /></div>
                <div class="card card-body grid gap-5 sm:grid-cols-2">
                    <h2 class="text-h4 sm:col-span-2">Coordonnées</h2>
                    <x-admin.textarea name="phones_text" label="Téléphones" :value="implode(PHP_EOL, old('phones', $site->phones ?? []))" rows="3" hint="Un numéro par ligne, au format +237 6XX XX XX XX." />
                    <x-admin.textarea name="emails_text" label="Adresses électroniques" :value="implode(PHP_EOL, old('emails', $site->emails ?? []))" rows="3" hint="Une adresse par ligne. Les messages du formulaire de contact y sont envoyés." />
                    <x-admin.textarea name="opening_hours_text" label="Horaires" :value="collect($site->opening_hours ?? [])->map(fn ($h) => $h['days'].' : '.$h['hours'])->implode(PHP_EOL)" rows="3" hint="Une ligne par créneau : « Lundi – samedi : 08:00 – 17:00 »." />
                    <x-admin.textarea name="specialties_text" label="Spécialités" :value="implode(PHP_EOL, old('specialties', $site->specialties ?? []))" rows="3" hint="Une spécialité par ligne." />
                    @foreach (['phones', 'emails', 'opening_hours', 'specialties'] as $f)
                        @if ($errors->has($f.'.*') || $errors->has($f.'.*.days') || $errors->has($f.'.*.hours'))
                            <p class="field-error sm:col-span-2"><x-icon name="circle-alert" /> {{ $errors->first($f.'.*') ?: $errors->first($f.'.*.hours') ?: $errors->first($f.'.*.days') }}</p>
                        @endif
                    @endforeach
                </div>
                <div class="card card-body grid gap-5 sm:grid-cols-3">
                    <h2 class="text-h4 sm:col-span-3">Localisation</h2>
                    <x-admin.input name="latitude" label="Latitude" :value="$site->latitude" inputmode="decimal" />
                    <x-admin.input name="longitude" label="Longitude" :value="$site->longitude" inputmode="decimal" />
                    <x-admin.input name="plus_code" label="Plus Code" :value="$site->plus_code" />
                    <p class="field-hint sm:col-span-3">La carte n’est affichée que si latitude et longitude sont renseignées (clic droit sur un point dans OpenStreetMap ou Google Maps pour les obtenir).</p>
                </div>
                <x-admin.seo :model="$site" />
            </div>
            <div class="space-y-4">
                <div class="card card-body space-y-3">
                    <x-admin.checkbox name="is_active" label="Afficher sur le site" :checked="$site->is_active" />
                    <x-admin.input name="sort_order" type="number" label="Ordre d’affichage" :value="$site->sort_order ?? 0" min="0" />
                </div>
                <div class="card card-body"><x-admin.image name="image" label="Image du centre" :path="$site->image_path" /></div>
                @if ($site->exists)
                    @can('delete', $site)
                        <div class="card card-body"><p class="text-sm text-subtle">Supprimer une implantation retire aussi ses informations du site.</p>
                            <button form="delete-site" class="btn btn-ghost btn-sm mt-3 text-danger"><x-icon name="trash-2" /> Supprimer l’implantation</button></div>
                    @endcan
                @endif
            </div>
        </div>
        <x-admin.form-actions :cancel="route('admin.sites.index')" />
    </form>
    @if ($site->exists)
        <form id="delete-site" method="POST" action="{{ route('admin.sites.destroy', $site) }}" data-confirm="Supprimer définitivement l’implantation « {{ $site->name }} » ?" data-confirm-label="Supprimer">@csrf @method('DELETE')</form>
    @endif
</x-layouts.admin>
