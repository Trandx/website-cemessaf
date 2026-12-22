@php
    $channels = old('channels', $profile->exists ? $profile->channels->map(fn ($c) => $c->only(['id', 'type', 'label', 'value', 'url', 'prefilled_message', 'sort_order', 'is_active']))->all() : [['type' => 'phone', 'is_active' => true]]);
    $types = \App\Models\ContactChannel::TYPES;
@endphp
<x-layouts.admin :title="$profile->exists ? $profile->name : 'Nouveau profil de contact'" :breadcrumbs="['Paramètres' => route('admin.settings.hub'), 'Profils de contact' => route('admin.contacts.index')]">
    <form method="POST" action="{{ $profile->exists ? route('admin.contacts.update', $profile) : route('admin.contacts.store') }}" novalidate>
        @csrf @if($profile->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_19rem]">
            <div class="space-y-3">
                <div class="card card-body grid grid-cols-1 gap-3 sm:grid-cols-[7rem_minmax(0,1fr)]">
                    <x-admin.input name="name" label="Nom du profil" :value="$profile->name" required maxlength="120" class="sm:col-span-2" hint="Visible par les visiteurs, ex. « Centre de Douala »." />
                    <x-admin.input name="country_code" label="Indicatif" :value="$profile->country_code" required maxlength="5" />
                    <x-admin.input name="phone" type="tel" label="Numéro principal" :value="$profile->phone" maxlength="32" hint="Sans l’indicatif. Utilisé par défaut pour l’appel, le SMS et WhatsApp." />
                    <x-admin.textarea name="description" label="Description" :value="$profile->description" rows="2" maxlength="500" class="sm:col-span-2" />
                </div>

                <div class="card" data-repeater>
                    <div class="card-header"><h2 class="card-title">Canaux de contact</h2>
                        <button type="button" class="btn btn-secondary btn-sm" data-repeater-add><x-icon name="plus" /> Ajouter un canal</button></div>
                    <div class="card-body">
                        <p class="field-hint !mt-0 mb-2">Valeur vide = numéro principal du profil. WhatsApp : n’activez le canal qu’après avoir vérifié que le numéro est bien enregistré sur WhatsApp.</p>
                        <ol class="space-y-2" data-repeater-list>
                            @foreach ($channels as $i => $ch)
                                @include('admin.contacts._channel', ['i' => $i, 'ch' => $ch, 'types' => $types])
                            @endforeach
                        </ol>
                        <template data-repeater-template>@include('admin.contacts._channel', ['i' => '__INDEX__', 'ch' => ['type' => 'phone', 'is_active' => true], 'types' => $types])</template>
                    </div>
                </div>
            </div>
            <div class="space-y-3">
                <div class="card card-body space-y-3">
                    <x-admin.checkbox name="is_active" label="Profil actif" :checked="$profile->is_active" />
                    <x-admin.checkbox name="show_in_widget" label="Afficher dans le bouton de contact" :checked="$profile->show_in_widget" hint="Bouton flottant présent sur toutes les pages publiques." />
                    <x-admin.checkbox name="use_for_appointments" label="Proposer pour les rendez-vous" :checked="$profile->use_for_appointments" hint="Appel et WhatsApp sur la page de prise de rendez-vous." />
                </div>
                <div class="card card-body space-y-3">
                    <x-admin.select name="site_id" label="Implantation" :options="$sites->pluck('name', 'id')" :value="$profile->site_id" placeholder="Aucune" />
                    <x-admin.input name="sort_order" type="number" label="Ordre d’affichage" :value="$profile->sort_order ?? 0" min="0" max="9999" />
                </div>
            </div>
        </div>
        <x-admin.form-actions :cancel="route('admin.contacts.index')" :label="$profile->exists ? 'Enregistrer' : 'Créer le profil'" />
    </form>
    @if ($profile->exists)
        <div class="mt-3 flex items-center justify-end gap-2 text-xs text-subtle">Supprimer ce profil et ses canaux <x-admin.delete-form :action="route('admin.contacts.destroy', $profile)" :label="'le profil « '.$profile->name.' »'" /></div>
    @endif
</x-layouts.admin>
