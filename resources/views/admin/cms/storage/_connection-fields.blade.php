{{-- Champs d'une connexion S3. Obligatoires d'abord, options ensuite ; affichage selon le fournisseur. --}}
@php
    $c = $connection ?? new \App\Models\StorageConnection(['provider' => 'rustfs', 'region' => 'us-east-1', 'use_ssl' => true, 'use_path_style_endpoint' => true]);
    $o = fn ($k, $d = null) => old("connection.$k", $d);
    $providers = collect(\App\Models\StorageConnection::PROVIDERS)->map(fn ($p) => $p[0]);
    $endpointValue = $c->endpoint;
@endphp
<div class="grid gap-3 sm:grid-cols-2" data-connection-fields>
    <x-admin.input name="connection[label]" label="Nom de la connexion" :value="$o('label', $c->label ?: 'RustFS')" required maxlength="120" hint="Pour la reconnaître dans la liste (ex. « RustFS — datacenter Douala »)." />
    <x-admin.select name="connection[provider]" label="Fournisseur" :options="$providers" :value="$o('provider', $c->provider)" required data-provider />
    <div data-show-if="connection[provider]:rustfs,minio,other">
        <x-admin.input name="connection[endpoint]" label="Endpoint" :value="$o('endpoint', $endpointValue)" required placeholder="stockage.exemple.cm:9000" hint="Adresse de l’API S3 (et non de la console d’administration), sans chemin." />
    </div>
    <div data-show-if="connection[provider]:aws">
        <x-admin.input name="connection[endpoint]" id="f-connection-endpoint-aws" label="Endpoint personnalisé (facultatif)" :value="$o('endpoint', $endpointValue)" placeholder="s3.eu-west-3.amazonaws.com" hint="Laissé vide : point d’accès régional d’Amazon S3." />
    </div>
    <x-admin.input name="connection[region]" label="Région" :value="$o('region', $c->region)" maxlength="60" hint="RustFS et MinIO : us-east-1 par défaut. Amazon S3 : région du bucket." />
    <x-admin.input name="connection[access_key]" label="Access key" :value="null" autocomplete="off" :placeholder="$c->hasCredential('access_key') ? 'Enregistrée — laisser vide pour la conserver' : ''" hint="Compte limité aux permissions du CMS (voir « Permissions IAM »)." />
    <x-admin.input name="connection[secret_key]" type="password" label="Secret key" :value="null" autocomplete="new-password" :placeholder="$c->hasCredential('secret_key') ? 'Enregistrée — laisser vide pour la conserver' : ''" hint="Chiffrée en base, jamais réaffichée ni journalisée." />
    <fieldset class="space-y-1.5 sm:col-span-2" data-show-if="connection[provider]:rustfs,minio,other">
        <legend class="mb-1 text-xs font-semibold text-subtle">Options de l’endpoint</legend>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="connection[use_ssl]" value="0"><input type="checkbox" class="checkbox" name="connection[use_ssl]" value="1" @checked($o('use_ssl', $c->use_ssl))> HTTPS (SSL) — à désactiver seulement sur un réseau privé</label>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="connection[use_path_style_endpoint]" value="0"><input type="checkbox" class="checkbox" name="connection[use_path_style_endpoint]" value="1" @checked($o('use_path_style_endpoint', $c->use_path_style_endpoint))> Adressage par chemin (path-style) — requis par RustFS et MinIO</label>
    </fieldset>
</div>
