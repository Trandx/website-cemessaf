<x-layouts.admin title="Profils de contact" subtitle="Numéros et canaux affichés dans le bouton de contact du site et sur les pages." :breadcrumbs="['Paramètres' => route('admin.settings.hub')]">
    <x-slot:actions><a href="{{ route('admin.contacts.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Nouveau profil</a></x-slot:actions>
    @if ($profiles->isEmpty())
        <div class="card card-body py-10 text-center"><x-icon name="contact" class="block mx-auto text-subtle [--icon-size:1.5rem]" /><p class="mt-2 text-sm text-subtle">Aucun profil. Créez-en un pour afficher vos numéros d’appel et de messagerie sur le site.</p></div>
    @else
        <div class="grid gap-2 md:grid-cols-2">
            @foreach ($profiles as $profile)
                <div class="card">
                    <div class="card-header">
                        <a href="{{ route('admin.contacts.edit', $profile) }}" class="card-title no-underline">{{ $profile->name }}</a>
                        <span class="flex gap-1">
                            @if (! $profile->is_active)<span class="badge">Inactif</span>@endif
                            @if ($profile->show_in_widget && $profile->is_active)<span class="badge badge-success">Bouton de contact</span>@endif
                            @if ($profile->use_for_appointments)<span class="badge badge-info">Rendez-vous</span>@endif
                        </span>
                    </div>
                    <div class="card-body space-y-1.5">
                        <p class="text-sm font-semibold tabular-nums text-strong">{{ $profile->displayPhone() ?: '—' }}</p>
                        <ul class="flex flex-wrap gap-1">
                            @foreach ($profile->channels as $ch)
                                @php $t = \App\Models\ContactChannel::TYPES[$ch->type] ?? null; @endphp
                                <li class="badge {{ $ch->is_active ? '' : 'opacity-60' }}" title="{{ $ch->is_active ? 'Actif' : 'Désactivé' }}"><x-icon :name="$t[1] ?? 'link'" /> {{ $ch->label ?: ($t[0] ?? $ch->type) }}@unless($ch->is_active) (désactivé)@endunless</li>
                            @endforeach
                        </ul>
                        @if ($profile->site)<p class="meta"><x-icon name="map-pin" class="[--icon-size:0.75rem]" /> {{ $profile->site->name }}</p>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.admin>
