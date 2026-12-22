<x-layouts.admin title="Mon profil" :subtitle="$user->role->label()">
    <div class="grid gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.profile.update') }}" class="card card-body space-y-3">@csrf @method('PUT')
            <h2 class="text-h4">Informations</h2>
            <x-admin.input name="name" label="Nom complet" :value="$user->name" required />
            <x-admin.input name="email" type="email" label="Adresse électronique" :value="$user->email" required />
            <button class="btn btn-primary btn-sm">Enregistrer</button>
        </form>

        <form method="POST" action="{{ route('admin.profile.password') }}" class="card card-body space-y-3">@csrf @method('PUT')
            <h2 class="text-h4">Mot de passe</h2>
            <x-admin.input name="current_password" type="password" label="Mot de passe actuel" autocomplete="current-password" required id="pw-current" />
            <x-admin.input name="password" type="password" label="Nouveau mot de passe" autocomplete="new-password" required hint="12 caractères minimum, avec majuscules, minuscules, chiffres et symboles." id="pw-new" />
            <x-admin.input name="password_confirmation" type="password" label="Confirmation" autocomplete="new-password" required id="pw-confirm" />
            <button class="btn btn-primary btn-sm">Changer le mot de passe</button>
        </form>

        <section class="card card-body space-y-3 lg:col-span-2" aria-labelledby="tfa-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="tfa-title" class="text-h4">Authentification à deux facteurs</h2>
                @if ($user->hasTwoFactorEnabled())<span class="badge badge-success"><x-icon name="shield-check" /> Activée</span>@else<span class="badge badge-warning"><x-icon name="shield-alert" /> Non activée</span>@endif
            </div>
            <p class="measure text-subtle">Chaque connexion demandera, en plus du mot de passe, un code à 6 chiffres généré par une application (Google Authenticator, Microsoft Authenticator, FreeOTP…). Fortement recommandé pour les administrateurs.</p>

            @if ($recoveryCodes)
                <div class="alert alert-warning"><x-icon name="key-round" /><div>
                    <p class="font-bold">Codes de secours : notez-les et conservez-les en lieu sûr. Ils ne seront plus affichés.</p>
                    <ul class="mt-3 grid grid-cols-2 gap-2 font-mono sm:grid-cols-4">@foreach ($recoveryCodes as $c)<li>{{ $c }}</li>@endforeach</ul>
                </div></div>
            @endif

            @if ($user->hasTwoFactorEnabled())
                <div class="flex flex-wrap gap-4">
                    <form method="POST" action="{{ route('admin.profile.two-factor.codes') }}" class="flex flex-wrap items-end gap-3">@csrf
                        <x-admin.input name="current_password" type="password" label="Mot de passe actuel" id="pw-codes" required />
                        <button class="btn btn-secondary btn-sm">Générer de nouveaux codes de secours</button>
                    </form>
                    <form method="POST" action="{{ route('admin.profile.two-factor.disable') }}" class="flex flex-wrap items-end gap-3" data-confirm="Désactiver la double authentification ? Votre compte sera moins protégé." data-confirm-label="Désactiver">@csrf @method('DELETE')
                        <x-admin.input name="current_password" type="password" label="Mot de passe actuel" id="pw-disable" required />
                        <button class="btn btn-ghost btn-sm text-danger">Désactiver</button>
                    </form>
                </div>
            @elseif ($pendingSecret)
                <div class="grid grid-cols-1 gap-4 md:grid-cols-[auto_1fr] md:items-start">
                    <canvas data-qr="{{ $otpauth }}" class="rounded-md border border-line" aria-label="QR code à scanner avec votre application d’authentification"></canvas>
                    <div class="space-y-4">
                        <p>1. Scannez ce QR code avec votre application.<br>Ou saisissez la clé manuellement : <code class="break-all font-bold">{{ trim(chunk_split($pendingSecret, 4, ' ')) }}</code></p>
                        <form method="POST" action="{{ route('admin.profile.two-factor.confirm') }}" class="flex flex-wrap items-end gap-3">@csrf
                            <x-admin.input name="code" label="2. Code affiché par l’application" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required />
                            <button class="btn btn-primary btn-sm">Confirmer l’activation</button>
                        </form>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('admin.profile.two-factor.enable') }}" class="flex flex-wrap items-end gap-3">@csrf
                    <x-admin.input name="current_password" type="password" label="Mot de passe actuel" id="pw-enable" required />
                    <button class="btn btn-primary btn-sm"><x-icon name="shield-check" /> Activer</button>
                </form>
            @endif
        </section>

        <form method="POST" action="{{ route('admin.profile.notifications') }}" id="notifications" class="card card-body space-y-3 lg:col-span-2">@csrf @method('PUT')
            <h2 class="text-h4">Notifications</h2>
            <x-admin.checkbox name="notify_by_email" label="Recevoir aussi les notifications par e-mail" :checked="$user->notify_by_email" hint="Rendez-vous, diffusions sociales, intégrations… selon vos droits. Les notifications internes (cloche) restent toujours actives." />
            <div><button class="btn btn-secondary btn-sm"><x-icon name="check" /> Enregistrer</button></div>
        </form>
        <section class="card card-body lg:col-span-2" aria-labelledby="sessions-title">
            <h2 id="sessions-title" class="text-h4">Sessions récentes</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($sessions as $s)
                    <li class="flex flex-wrap justify-between gap-2 py-2"><span>{{ \Illuminate\Support\Str::limit($s->user_agent, 80) }}</span><span class="text-subtle">{{ $s->ip_address }}, {{ \Carbon\Carbon::createFromTimestamp($s->last_activity)->diffForHumans() }}@if($s->id === session()->getId()) <span class="badge badge-primary">Cette session</span>@endif</span></li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.admin>
