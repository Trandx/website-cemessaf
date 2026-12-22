<x-layouts.admin title="Notifications" subtitle="Les notifications internes sont envoyées aux utilisateurs concernés selon leurs droits. Activez l’e-mail par type d’événement." :breadcrumbs="['Paramètres' => route('admin.settings.hub')]">
    <form method="POST" action="{{ route('admin.notification-settings.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="card overflow-hidden">
            <table class="table table-stack">
                <thead><tr><th>Événement</th><th>Destinataires internes</th><th>Envoi par e-mail</th><th>Adresses supplémentaires</th></tr></thead>
                <tbody>
                @foreach ($types as $type => $meta)
                    <tr>
                        <td data-label="Événement"><span class="font-semibold text-strong">{{ $meta['label'] }}</span><span class="block text-xs text-subtle">{{ $meta['description'] ?? '' }}</span></td>
                        <td data-label="Destinataires" class="text-xs">Utilisateurs ayant le droit « {{ \App\Support\Permissions::all()[$meta['permission']] ?? $meta['permission'] }} »</td>
                        <td data-label="E-mail"><x-admin.checkbox name="notify_{{ $type }}_mail" label="Activé" :checked="($s['notify_'.$type.'_mail'] ?? '1') === '1'" /></td>
                        <td data-label="Adresses">
                            <label for="f-notify_{{ $type }}_emails" class="sr-only">Adresses supplémentaires pour {{ $meta['label'] }}</label>
                            <input id="f-notify_{{ $type }}_emails" name="notify_{{ $type }}_emails" value="{{ old('notify_'.$type.'_emails', $s['notify_'.$type.'_emails'] ?? '') }}" class="field" placeholder="accueil@exemple.cm, …">
                            @error('notify_'.$type.'_emails')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="field-hint">Chaque utilisateur peut aussi refuser les e-mails depuis son profil ; il reçoit alors uniquement les notifications internes (cloche).</p>
        <x-admin.form-actions :cancel="route('admin.settings.hub')" />
    </form>
</x-layouts.admin>
