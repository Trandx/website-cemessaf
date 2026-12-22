@php $creating = ! $integration->exists; @endphp
<x-layouts.admin :title="$creating ? 'Connecter '.($connector?->label() ?? 'un compte') : $integration->name" :breadcrumbs="['Paramètres' => route('admin.settings.hub'), 'Réseaux sociaux' => route('admin.integrations.index')]">
    @if (! $connector)
        <div class="card card-body">
            <p class="mb-2 text-sm">Choisissez la plateforme à connecter :</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($connectors as $key => $c)<a href="{{ route('admin.integrations.create', ['plateforme' => $key]) }}" class="btn btn-secondary btn-sm"><x-icon :name="$c->icon()" /> {{ $c->label() }}</a>@endforeach
            </div>
        </div>
    @else
        @unless ($creating)
            <x-slot:actions>
                <form method="POST" action="{{ route('admin.integrations.test', $integration) }}">@csrf<button class="btn btn-primary btn-sm"><x-icon name="plug-zap" /> Tester la connexion</button></form>
                @if (in_array($integration->platform, ['linkedin', 'x', 'youtube'], true))
                    <form method="POST" action="{{ route('admin.integrations.refresh', $integration) }}">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="refresh-cw" /> Renouveler le jeton</button></form>
                @endif
            </x-slot:actions>
        @endunless
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_19rem]">
            <form method="POST" action="{{ $creating ? route('admin.integrations.store') : route('admin.integrations.update', $integration) }}" class="space-y-3" autocomplete="off" novalidate>
                @csrf @unless($creating) @method('PUT') @endunless
                <input type="hidden" name="platform" value="{{ $integration->platform }}">
                <div class="card">
                    <div class="card-header"><h2 class="card-title"><span class="pf ch-{{ $integration->platform }}"><x-icon :name="$connector->icon()" /></span> {{ $connector->label() }}</h2>
                        <span class="badge {{ $connector->isAutomatic() ? 'badge-success' : '' }}">{{ $connector->isAutomatic() ? 'Publication par API' : 'Partage assisté' }}</span></div>
                    <div class="card-body space-y-3">
                        <p class="text-sm text-subtle">{{ $connector->capabilities() }}</p>
                        <x-admin.input name="name" label="Nom du compte dans Web-X" :value="$integration->name ?? $connector->label()" required maxlength="120" hint="Exemple : Page Facebook du centre de Douala." />
                        @php $af = $connector->accountField(); @endphp
                        @if ($af['label'])
                            <x-admin.input name="account_id" :label="$af['label']" :value="$integration->account_id" :required="$af['required']" maxlength="190" :hint="$af['hint']" />
                        @endif
                    </div>
                </div>

                @if ($connector->credentialFields())
                    <div class="card">
                        <div class="card-header"><h2 class="card-title"><x-icon name="key-round" /> Identifiants</h2><span class="flex items-center gap-1 text-xs text-subtle"><x-icon name="lock" class="[--icon-size:0.8rem]" /> Chiffrés en base</span></div>
                        <div class="card-body space-y-3">
                            @unless ($creating)<p class="alert alert-info text-xs"><x-icon name="info" /> Pour des raisons de sécurité, les valeurs enregistrées ne sont jamais réaffichées. Laissez un champ vide pour conserver la valeur actuelle.</p>@endunless
                            @foreach ($connector->credentialFields() as $key => $field)
                                @php $has = ! $creating && $integration->hasCredential($key); $id = 'cred-'.$key; @endphp
                                <div>
                                    <label for="{{ $id }}" class="field-label flex items-center gap-1.5">{{ $field['label'] }}
                                        @if ($field['required'] && ! $has)<span class="text-danger" aria-hidden="true">*</span>@endif
                                        @if ($has)<span class="badge badge-success"><x-icon name="check" /> Configuré</span>@endif
                                    </label>
                                    <input id="{{ $id }}" name="credentials[{{ $key }}]" type="{{ $field['secret'] ? 'password' : 'text' }}" class="field font-mono" autocomplete="off" spellcheck="false"
                                        @if($has) placeholder="•••••••• (inchangé)" @endif @if(! $field['secret'] && ! $has) value="{{ old('credentials.'.$key) }}" @endif
                                        @error('credentials.'.$key) aria-invalid="true" @enderror>
                                    @isset($field['hint'])<p class="field-hint">{{ $field['hint'] }}</p>@endisset
                                    @error('credentials.'.$key)<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($connector->settingFields())
                    <div class="card">
                        <div class="card-header"><h2 class="card-title"><x-icon name="sliders-horizontal" /> Options de publication</h2></div>
                        <div class="card-body space-y-3">
                            @foreach ($connector->settingFields() as $key => $field)
                                @php $value = $integration->setting($key, $field['default'] ?? null); @endphp
                                @if ($field['type'] === 'select')
                                    <x-admin.select name="settings[{{ $key }}]" :label="$field['label']" :options="$field['options']" :value="$value" :hint="$field['hint'] ?? null" />
                                @elseif ($field['type'] === 'textarea')
                                    <x-admin.textarea name="settings[{{ $key }}]" :label="$field['label']" :value="$value" rows="3" :hint="$field['hint'] ?? null" />
                                @else
                                    <x-admin.input name="settings[{{ $key }}]" :label="$field['label']" :value="$value" :hint="$field['hint'] ?? null" />
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="card card-body"><x-admin.checkbox name="is_active" label="Intégration active" :checked="$integration->is_active" hint="Désactivée, elle n’est plus proposée dans les événements et ses diffusions en attente restent bloquées." /></div>
                <x-admin.form-actions :cancel="route('admin.integrations.index')" :label="$creating ? 'Enregistrer' : 'Enregistrer les modifications'" />
            </form>

            <div class="space-y-3">
                @unless ($creating)
                    <div class="card card-body space-y-2 text-sm">
                        <h2 class="text-sm">État de la connexion</h2>
                        <p><span class="badge {{ $integration->statusBadge() }}">{{ $integration->statusLabel() }}</span></p>
                        @if ($integration->account_name)<p><span class="text-subtle">Compte :</span> {{ $integration->account_name }}</p>@endif
                        <p class="text-xs text-subtle">Dernier test : {{ $integration->last_tested_at?->format('d/m/Y H:i') ?? 'jamais' }}</p>
                        @if ($integration->token_expires_at)<p class="text-xs {{ $integration->tokenExpiresSoon() ? 'font-semibold text-warning' : 'text-subtle' }}">Jeton valable jusqu’au {{ $integration->token_expires_at->format('d/m/Y H:i') }}</p>@endif
                        @if ($integration->last_error)<p class="alert alert-danger text-xs"><x-icon name="circle-x" /> {{ $integration->last_error }}</p>@endif
                    </div>
                    @if ($recent->isNotEmpty())
                        <div class="card">
                            <div class="card-header"><h2 class="card-title">Dernières diffusions</h2></div>
                            <ul class="divide-y divide-line text-xs">
                                @foreach ($recent as $pub)
                                    <li class="flex items-center justify-between gap-2 px-3 py-1.5"><span class="truncate">{{ $pub->post?->title }}</span><span class="badge {{ $pub->statusBadge() }}">{{ $pub->statusLabel() }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="card card-body space-y-2">
                        <form method="POST" action="{{ route('admin.integrations.toggle', $integration) }}">@csrf
                            <button class="btn btn-secondary btn-sm w-full"><x-icon :name="$integration->is_active ? 'pause' : 'play'" /> {{ $integration->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.integrations.destroy', $integration) }}" data-confirm="Supprimer « {{ $integration->name }} » ? Les accès seront révoqués lorsque la plateforme le permet, les identifiants effacés et les diffusions en attente annulées." data-confirm-label="Supprimer et révoquer">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-sm w-full text-danger"><x-icon name="trash-2" /> Supprimer et révoquer</button>
                        </form>
                    </div>
                @else
                    <div class="card card-body text-xs text-subtle space-y-1.5">
                        <p class="font-semibold text-strong">Où trouver ces informations ?</p>
                        <p>La procédure détaillée pour chaque plateforme figure dans le guide d’administration (docs/ADMINISTRATION.md, section « Réseaux sociaux »).</p>
                        <p>Après l’enregistrement, utilisez « Tester la connexion » : Web-X vérifie les accès sans rien publier.</p>
                    </div>
                @endunless
            </div>
        </div>
    @endif
</x-layouts.admin>
