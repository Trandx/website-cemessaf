@php
    use App\Services\Storage\IamPolicy;
    $size = fn ($b) => \Illuminate\Support\Number::fileSize((int) $b, 1);
    $roles = ['public' => ['Stockage public', 'globe', 'Médias diffusés sur le site : images, vidéos, fichiers de la médiathèque.'], 'prive' => ['Stockage privé', 'lock', 'Documents confidentiels, délivrés après autorisation.']];
    $s3Spaces = collect($spaces)->map(fn ($name) => $managed[$name] ?? null)->filter();
    $policy = $s3Spaces->isNotEmpty() ? IamPolicy::account($s3Spaces->map(fn ($d) => ['bucket' => $d->bucket, 'prefix' => (string) $d->root, 'public' => ! $d->isPrivate()])->values()->all()) : null;
    $publicSpace = $managed[$spaces['public']] ?? null;
    $others = collect($available)->keys()->reject(fn ($n) => in_array($n, $spaces, true))
        ->filter(fn ($n) => ($available[$n]['cloud'] ?? false) || ($counts[$n]->files ?? 0) || ($docCounts[$n] ?? 0));
@endphp
<x-layouts.admin title="Stockage" subtitle="Accès aux fichiers : un espace public et un espace privé, sur le serveur ou sur un stockage objet compatible S3 (RustFS…)." :breadcrumbs="['CMS' => route('admin.settings.hub', ['espace' => 'cms'])]">
    <x-slot:actions>
        <a href="{{ route('admin.cms.media.index') }}" class="btn btn-ghost btn-sm"><x-icon name="images" /> Médiathèque</a>
    </x-slot:actions>

    @foreach (['disk', 'connection'] as $err)
        @error($err)<p class="alert alert-danger mb-3 text-sm"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
    @endforeach

    <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
        @foreach ($roles as $role => [$title, $icon, $desc])
            @php $name = $spaces[$role]; $m = $managed[$name] ?? null; $meta = $available[$name] ?? []; @endphp
            <section class="card flex flex-col" aria-labelledby="space-{{ $role }}">
                <div class="card-header">
                    <h2 id="space-{{ $role }}" class="card-title"><x-icon :name="$icon" /> {{ $title }}</h2>
                    @if (! ($meta['cloud'] ?? false))<span class="badge">Serveur</span>
                    @elseif ($m?->last_tested_at)<span class="badge {{ $m->last_test_ok ? 'badge-success' : 'badge-danger' }}" data-storage-badge>{{ $m->last_test_ok ? 'Vérifié '.$m->last_tested_at->diffForHumans() : 'Échec du dernier test' }}</span>
                    @else<span class="badge" data-storage-badge>Non vérifié</span>@endif
                </div>
                <div class="card-body flex-1 space-y-2">
                    <p class="text-xs text-subtle">{{ $desc }}</p>
                    <dl class="grid grid-cols-[9rem_minmax(0,1fr)] gap-x-3 gap-y-1 text-sm">
                        <dt class="text-subtle">Fournisseur</dt>
                        <dd class="font-medium text-strong">{{ $m ? $m->server?->providerLabel().' — '.$m->server?->label : ($meta['label'] ?? $name) }}</dd>
                        @if ($m)
                            <dt class="text-subtle">Endpoint</dt><dd class="break-all">{{ $m->server?->endpointUrl() ?? 'point d’accès régional AWS' }}</dd>
                            <dt class="text-subtle">Emplacement</dt><dd class="break-all"><code>{{ $m->bucket }}{{ $m->root ? '/'.$m->root : '' }}</code></dd>
                            @if ($m->isPrivate())
                                <dt class="text-subtle">Accès</dt><dd>URL signées, {{ $m->signed_ttl }} min ; aucun accès public</dd>
                            @else
                                <dt class="text-subtle">Diffusion</dt><dd class="break-all">{{ $m->cdn_url ? 'CDN '.$m->cdn_url : ($m->public_url ?: 'endpoint S3') }}</dd>
                            @endif
                        @endif
                        <dt class="text-subtle">Fichiers</dt>
                        <dd class="tabular-nums">{{ $role === 'public' ? ($counts[$name]->files ?? 0).' média(s), '.$size($counts[$name]->bytes ?? 0) : ($docCounts[$name] ?? 0).' document(s)' }}</dd>
                    </dl>
                    <div class="text-xs" data-storage-test-result></div>
                </div>
                <div class="flex flex-wrap justify-end gap-2 border-t border-line px-3 py-2">
                    @if ($meta['cloud'] ?? false)
                        <button type="button" class="btn btn-ghost btn-sm" data-storage-test data-url="{{ route('admin.cms.storage.test-disk', $name) }}"><x-icon name="plug-zap" /> Tester</button>
                    @endif
                    <a href="{{ route('admin.cms.storage.space', $role) }}" class="btn btn-secondary btn-sm"><x-icon name="settings-2" /> Configurer</a>
                </div>
            </section>
        @endforeach
    </div>

    <section class="card mt-3" aria-labelledby="conn-title">
        <div class="card-header"><h2 id="conn-title" class="card-title"><x-icon name="plug" /> Connexions S3</h2><span class="text-xs text-subtle">Créées depuis la configuration d’un espace, réutilisables par les deux.</span></div>
        @if ($connections->isEmpty())
            <p class="card-body text-sm text-subtle">Aucune connexion : choisissez « Stockage objet S3 » dans la configuration d’un espace.</p>
        @else
            <div class="table-wrap"><table class="table">
                <thead><tr><th scope="col">Connexion</th><th scope="col">Endpoint</th><th scope="col">Région</th><th scope="col">Espaces</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($connections as $c)
                        <tr>
                            <td><p class="font-semibold text-strong">{{ $c->label }}</p><p class="text-xs text-subtle">{{ $c->providerLabel() }}{{ $c->use_path_style_endpoint ? ' · path-style' : '' }}</p></td>
                            <td class="text-xs">{{ $c->endpointUrl() ?? 'régional (AWS)' }} @if ($c->endpoint && ! $c->use_ssl)<span class="badge badge-warning">sans HTTPS</span>@endif</td>
                            <td class="text-xs">{{ $c->region }}</td>
                            <td class="text-xs tabular-nums">{{ $c->disks_count }}</td>
                            <td><div class="flex justify-end gap-1">
                                <a href="{{ route('admin.cms.storage.connection', $c) }}" class="btn btn-ghost btn-icon btn-sm" title="Modifier"><x-icon name="pencil" /><span class="sr-only">Modifier {{ $c->label }}</span></a>
                                @unless ($c->disks_count)
                                    <form method="POST" action="{{ route('admin.cms.storage.connection.destroy', $c) }}" data-confirm="Supprimer la connexion « {{ $c->label }} » ? Ses clés seront effacées." data-confirm-label="Supprimer">@csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Supprimer"><x-icon name="trash-2" /><span class="sr-only">Supprimer {{ $c->label }}</span></button></form>
                                @endunless
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </section>

    @if ($others->isNotEmpty())
        <section class="card mt-3" aria-labelledby="others-title">
            <div class="card-header"><h2 id="others-title" class="card-title"><x-icon name="archive" /> Autres espaces</h2><span class="text-xs text-subtle">Espaces précédents ou définis dans .env : leurs fichiers restent servis jusqu’à leur migration.</span></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th scope="col">Espace</th><th scope="col">Accès</th><th scope="col" class="text-right">Fichiers</th><th scope="col">Test</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($others as $name)
                        @php $m = $managed[$name] ?? null; $files = ($counts[$name]->files ?? 0) + ($docCounts[$name] ?? 0); @endphp
                        <tr>
                            <td><p class="font-semibold text-strong">{{ $available[$name]['label'] }}</p><p class="text-xs text-subtle"><code>{{ $name }}</code>{{ $m ? ' · '.$m->bucket.($m->root ? '/'.$m->root : '') : '' }}</p></td>
                            <td class="text-xs">{{ ['public' => 'Public', 'signed' => 'Privé (URL signées)', 'private' => 'Privé (serveur)'][$available[$name]['url_mode']] ?? '' }}</td>
                            <td class="text-right text-xs tabular-nums">{{ $files }}</td>
                            <td class="text-xs" data-storage-test-result></td>
                            <td><div class="flex justify-end gap-1">
                                @if ($available[$name]['cloud'])<button type="button" class="btn btn-ghost btn-sm" data-storage-test data-url="{{ route('admin.cms.storage.test-disk', $name) }}"><x-icon name="plug-zap" /> Tester</button>@endif
                                @if ($m && ! $files)
                                    <form method="POST" action="{{ route('admin.cms.storage.destroy', $m) }}" data-confirm="Supprimer l’espace « {{ $m->label }} » ? Les fichiers du bucket ne sont pas modifiés." data-confirm-label="Supprimer">@csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Supprimer"><x-icon name="trash-2" /><span class="sr-only">Supprimer {{ $m->label }}</span></button></form>
                                @endif
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </section>
    @endif

    <div class="mt-3 grid grid-cols-1 gap-3 xl:grid-cols-2">
        <section class="card" aria-labelledby="mig-title">
            <div class="card-header"><h2 id="mig-title" class="card-title"><x-icon name="arrow-right-left" /> Migration des fichiers</h2></div>
            <div class="card-body space-y-2 text-sm">
                <p>Les transferts se font sur le serveur, en ligne de commande. La simulation ne modifie rien ; la migration reprend après une interruption et vérifie chaque fichier par empreinte SHA-256.</p>
                <pre class="overflow-x-auto rounded-md bg-muted p-2 text-xs"><code>php artisan storage:migrate --from=public --to={{ $spaces['public'] }} --dry-run
php artisan storage:migrate --from=public --to={{ $spaces['public'] }}
php artisan storage:migrate --from=local --to={{ $spaces['prive'] }}</code></pre>
                @if ($migrations->isNotEmpty())
                    <ul class="divide-y divide-line rounded-md border border-line text-xs">
                        @foreach ($migrations as $route => $rows)
                            <li class="flex flex-wrap items-center gap-2 px-2 py-1.5"><span class="font-semibold text-strong">{{ $route }}</span>
                                @foreach ($rows as $r)<span class="badge {{ ['migrated' => 'badge-success', 'skipped' => '', 'failed' => 'badge-danger', 'unverified' => 'badge-warning'][$r->status] ?? '' }}">{{ ['migrated' => 'transférés', 'skipped' => 'déjà présents', 'failed' => 'échecs', 'unverified' => 'non vérifiés'][$r->status] ?? $r->status }} : {{ $r->total }}</span>@endforeach
                                <span class="ml-auto text-subtle">{{ \Illuminate\Support\Carbon::parse($rows->max('last'))->diffForHumans() }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section class="card" aria-labelledby="iam-title">
            <div class="card-header"><h2 id="iam-title" class="card-title"><x-icon name="key-round" /> Permissions IAM</h2></div>
            <div class="card-body space-y-2 text-sm">
                <p>Le compte du CMS n’a besoin que de cinq permissions : <code>s3:ListBucket</code>, <code>s3:GetBucketLocation</code>, <code>s3:GetObject</code>, <code>s3:PutObject</code>, <code>s3:DeleteObject</code>. Aucune création de bucket, aucune ACL, aucun accès aux autres buckets.</p>
                @if ($policy)
                    <details><summary class="cursor-pointer text-sm font-semibold text-primary">Politique du compte pour les espaces configurés</summary>
                        <pre class="mt-2 max-h-72 overflow-auto rounded-md bg-muted p-2 text-xs"><code>{{ IamPolicy::json($policy) }}</code></pre></details>
                @endif
                @if ($publicSpace)
                    <details><summary class="cursor-pointer text-sm font-semibold text-primary">Lecture publique de l’espace public (politique du bucket)</summary>
                        <p class="mt-2 text-xs text-subtle">À appliquer au bucket, et non au compte : elle ne couvre que le préfixe public, jamais l’espace privé.</p>
                        <pre class="mt-1 max-h-72 overflow-auto rounded-md bg-muted p-2 text-xs"><code>{{ IamPolicy::json(IamPolicy::publicRead($publicSpace->bucket, (string) $publicSpace->root)) }}</code></pre></details>
                @endif
                <p class="text-xs text-subtle">Détails et cas particuliers : docs/STOCKAGE.md.</p>
            </div>
        </section>
    </div>
</x-layouts.admin>
