@php
    $public = $role === 'public';
    $isS3 = old('provider', $disk ? 's3' : ($envDisk ? 's3' : 'local')) === 's3';
    $sharedConnection = $other?->connection_id;
    $selected = old('connection_id', $disk?->connection_id ?? $sharedConnection ?? ($connections->first()?->id ?? 'new'));
    $connectionOptions = $connections->mapWithKeys(fn ($c) => [$c->id => $c->label.' — '.$c->providerLabel().($c->endpoint ? ' · '.$c->endpoint : '').($c->id === $sharedConnection ? ' (utilisée par le stockage '.($public ? 'privé' : 'public').')' : '')])->all() + ['new' => 'Nouvelle connexion…'];
    $suggestedPrefix = $public ? 'public' : 'private';
@endphp
<x-layouts.admin :title="$label" :subtitle="$public ? 'Images, vidéos, documents et ressources diffusés publiquement sur le site.' : 'Documents confidentiels : jamais accessibles directement, délivrés par le site après authentification et autorisation.'" :breadcrumbs="['CMS' => route('admin.settings.hub', ['espace' => 'cms']), 'Stockage' => route('admin.cms.storage.index')]">
    <form method="POST" action="{{ route('admin.cms.storage.space.update', $role) }}" class="max-w-4xl space-y-3" novalidate data-storage-form data-test-url="{{ route('admin.cms.storage.space.test', $role) }}">
        @csrf @method('PUT')
        @error('diagnostic')<p class="alert alert-danger text-sm" role="alert"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
        @if ($envDisk)<p class="alert alert-info text-sm"><x-icon name="info" /> Espace actuel : « {{ $envDisk }} », défini dans le fichier .env. Enregistrer ce formulaire le remplace par un espace géré ici.</p>@endif

        <section class="card">
            <div class="card-header"><h2 class="card-title"><x-icon name="server" /> Fournisseur <span class="text-danger" aria-hidden="true">*</span></h2></div>
            <div class="card-body grid gap-2 sm:grid-cols-2" role="radiogroup" aria-label="Fournisseur">
                <label class="wx-choice"><input type="radio" name="provider" value="local" @checked(! $isS3)>
                    <span><span class="font-semibold text-strong">Serveur (disque local)</span><span class="block text-xs text-subtle">{{ $public ? 'storage/app/public, servi par le site.' : 'storage/app/private, hors de la racine web.' }}</span></span></label>
                <label class="wx-choice"><input type="radio" name="provider" value="s3" @checked($isS3)>
                    <span><span class="font-semibold text-strong">Stockage objet S3</span><span class="block text-xs text-subtle">RustFS, MinIO, Amazon S3 ou compatible.</span></span></label>
            </div>
        </section>

        <div class="space-y-3" data-show-if="provider:s3">
            <section class="card">
                <div class="card-header"><h2 class="card-title"><x-icon name="plug" /> Connexion</h2></div>
                <div class="card-body space-y-3">
                    <x-admin.select name="connection_id" label="Connexion au serveur" :options="$connectionOptions" :value="$selected" required
                        :hint="$sharedConnection ? 'Le stockage '.($public ? 'privé' : 'public').' utilise déjà une connexion : réutilisez-la pour ne rien ressaisir (même serveur, même compte).' : 'Une connexion peut servir aux deux espaces.'" />
                    <div data-show-if="connection_id:new" class="rounded-lg border border-dashed border-line p-3">
                        @include('admin.cms.storage._connection-fields', ['connection' => null])
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title"><x-icon name="hard-drive" /> Emplacement</h2></div>
                <div class="card-body grid gap-3 sm:grid-cols-2">
                    <x-admin.input name="bucket" label="Bucket" :value="$disk?->bucket ?? $other?->bucket" required maxlength="63" hint="Doit exister : le CMS ne crée pas de bucket." />
                    <x-admin.input name="prefix" label="Préfixe (facultatif)" :value="$disk?->root ?? ($other ? $suggestedPrefix : null)" maxlength="190" :placeholder="$suggestedPrefix"
                        hint="Dossier logique des fichiers dans le bucket. Obligatoire et distinct si les deux espaces partagent le même bucket." />
                </div>
            </section>

            @if ($public)
                <section class="card">
                    <div class="card-header"><h2 class="card-title"><x-icon name="globe" /> Diffusion publique</h2></div>
                    <div class="card-body grid gap-3 sm:grid-cols-2">
                        <x-admin.input name="public_url" type="url" label="URL publique (facultatif)" :value="$disk?->public_url" placeholder="https://fichiers.exemple.cm" hint="Adresse de la racine du bucket ; le préfixe est ajouté automatiquement." />
                        <x-admin.input name="cdn_url" type="url" label="CDN (facultatif)" :value="$disk?->cdn_url" placeholder="https://cdn.exemple.cm" hint="Utilisé en priorité pour les liens s’il est renseigné." />
                        <p class="text-xs text-subtle sm:col-span-2">La lecture publique se règle sur le bucket (politique limitée à ce préfixe) ou le CDN, pas sur les permissions du compte : le CMS n’envoie aucune ACL.</p>
                    </div>
                </section>
            @else
                <section class="card">
                    <div class="card-header"><h2 class="card-title"><x-icon name="lock" /> Accès contrôlé</h2></div>
                    <div class="card-body grid gap-3 sm:grid-cols-2">
                        <x-admin.input name="signed_ttl" type="number" label="Durée des URL signées, en minutes (facultatif)" :value="$disk?->signed_ttl ?? $defaultTtl" min="1" max="10080" hint="Après vérification des droits, le site délivre un lien temporaire. 15 minutes par défaut." />
                        <p class="text-xs text-subtle">Aucun accès public direct : le diagnostic vérifie qu’une requête anonyme est refusée avant d’enregistrer.</p>
                    </div>
                </section>
            @endif

            @include('admin.cms.storage._diagnostic', ['result' => session('diagnostic')])
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 rounded-lg border border-line bg-page p-2">
            <a href="{{ route('admin.cms.storage.index') }}" class="btn btn-ghost btn-sm">Annuler</a>
            <button type="button" class="btn btn-secondary btn-sm" data-storage-run data-show-if="provider:s3"><x-icon name="plug-zap" /> Tester la configuration</button>
            <button class="btn btn-primary btn-sm"><x-icon name="save" /> Vérifier et enregistrer</button>
        </div>
    </form>
</x-layouts.admin>
