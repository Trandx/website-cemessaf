<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Admin\Concerns\HandlesContent;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\MediaFile;
use App\Models\StorageConnection;
use App\Models\StorageDisk;
use App\Services\Storage\StorageManager;
use App\Support\ContentSecurityPolicy;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CMS › Stockage — accès aux fichiers.
 *
 * Deux espaces configurés indépendamment :
 *  - stockage public : médias diffusés (URL publique, CDN facultatif) ;
 *  - stockage privé : documents, aucun accès direct (URL temporaires signées après autorisation).
 * Chacun est soit le disque du serveur, soit un emplacement (bucket + préfixe) sur une
 * connexion S3 réutilisable : un même serveur RustFS et un même compte peuvent servir les deux.
 * Rien n'est enregistré sans diagnostic réussi (StorageDiagnostics).
 */
class StorageController extends Controller
{
    use HandlesContent;

    /** rôle (segment d'URL) => [réglage, disque local, mode d'accès S3, libellé] */
    public const ROLES = [
        'public' => ['storage_media_disk', 'public', 'public', 'Stockage public'],
        'prive' => ['storage_documents_disk', 'local', 'signed', 'Stockage privé'],
    ];

    public function __construct(private StorageManager $storage) {}

    public function index(): View
    {
        $this->authorize('storage.manage');
        $counts = MediaFile::query()->selectRaw('disk, count(*) as files, coalesce(sum(size), 0) as bytes')->groupBy('disk')->get()->keyBy('disk');
        $docCounts = Document::query()->selectRaw('disk, count(*) as files')->groupBy('disk')->pluck('files', 'disk');
        $migrations = DB::table('storage_migration_items')->selectRaw('source_disk, target_disk, status, count(*) as total, max(updated_at) as last')
            ->groupBy('source_disk', 'target_disk', 'status')->get()->groupBy(fn ($r) => $r->source_disk.' → '.$r->target_disk);
        $managed = StorageDisk::query()->with('server')->orderBy('label')->get()->keyBy('name');

        return view('admin.cms.storage.index', [
            'available' => $this->storage->available(),
            'managed' => $managed,
            'connections' => StorageConnection::query()->withCount('disks')->orderBy('label')->get(),
            'spaces' => [
                'public' => $this->storage->mediaDisk(),
                'prive' => $this->storage->documentsDisk(),
            ],
            'counts' => $counts,
            'docCounts' => $docCounts,
            'migrations' => $migrations,
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Espaces public / privé                                              */
    /* ------------------------------------------------------------------ */

    public function editSpace(string $role): View
    {
        $this->authorize('storage.manage');
        [$setting, $local, $mode, $label] = $this->role($role);
        $current = Settings::get($setting) ?: $local;
        $disk = StorageDisk::query()->with('server')->where('name', $current)->first();
        $other = StorageDisk::query()->with('server')->where('name', $role === 'public' ? $this->storage->documentsDisk() : $this->storage->mediaDisk())->first();

        return view('admin.cms.storage.space', [
            'role' => $role,
            'label' => $label,
            'mode' => $mode,
            'current' => $current,
            'disk' => $disk,
            'other' => $other,
            'envDisk' => ! $disk && $current !== $local ? $current : null,
            'connections' => StorageConnection::query()->orderBy('label')->get(),
            'defaultTtl' => 15,
        ]);
    }

    public function testSpace(Request $request, string $role): JsonResponse
    {
        $this->authorize('storage.manage');
        [$connection, $disk] = $this->candidate($request, $role);
        $result = $this->storage->diagnose($this->configFor($connection, $disk));

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function updateSpace(Request $request, string $role): RedirectResponse|JsonResponse
    {
        $this->authorize('storage.manage');
        [$setting, $local, , $label] = $this->role($role);
        $before = Settings::get($setting) ?: $local;

        if ($request->input('provider') === 'local') {
            Settings::put([$setting => $local]);
            $this->flushStorage();
            $this->audit('storage.space', "{$label} : disque du serveur", null, ['avant' => $before]);

            return redirect()->route('admin.cms.storage.index')->with('success', "{$label} : disque du serveur.".$this->migrationHint($before, $local));
        }

        [$connection, $disk] = $this->candidate($request, $role);
        $result = $this->storage->diagnose($this->configFor($connection, $disk));
        if (! $result['ok']) {
            return $this->refuse($request, $result);
        }

        DB::transaction(function () use ($connection, $disk, $result, $setting) {
            $connection->forceFill(['last_tested_at' => now(), 'last_test_ok' => true, 'last_error' => null])->save();
            $disk->connection_id = $connection->id;
            // Même emplacement qu'un espace existant : on le réutilise plutôt que de le dupliquer.
            $existing = StorageDisk::query()->where('url_mode', $disk->url_mode)->get()
                ->first(fn (StorageDisk $d) => $d->id !== $disk->id && $d->sameLocation($connection->id, $disk->bucket, $disk->root));
            if ($existing) {
                $existing->fill($disk->only(['public_url', 'cdn_url', 'signed_ttl']));
                $disk = $existing;
            }
            $disk->forceFill(['is_active' => true, 'last_tested_at' => now(), 'last_test_ok' => true, 'last_error' => null])->save();
            Settings::put([$setting => $disk->name]);
        });
        $this->flushStorage();
        $name = Settings::get($setting);
        $this->audit('storage.space', "{$label} : {$name}", null, ['avant' => $before, 'diagnostic' => collect($result['steps'])->map(fn ($s) => $s['key'].':'.$s['status'])->all()]);

        $warnings = collect($result['steps'])->where('status', 'warn')->pluck('message')->implode(' ');

        $message = "{$label} enregistré : connexion, bucket et permissions vérifiés.".$this->migrationHint($before, $name);

        return redirect()->route('admin.cms.storage.index')
            ->with($warnings ? 'warning' : 'success', $warnings ? $message.' À vérifier : '.$warnings : $message);
    }

    /** Diagnostic d'un espace déjà enregistré (ou défini dans .env). */
    public function testDisk(string $disk): JsonResponse
    {
        $this->authorize('storage.manage');
        abort_unless($this->storage->exists($disk) && $this->storage->available()[$disk]['cloud'], 404);
        $result = $this->storage->diagnose(config("filesystems.disks.$disk"));
        if ($model = StorageDisk::query()->where('name', $disk)->first()) {
            $model->forceFill(['last_tested_at' => now(), 'last_test_ok' => $result['ok'], 'last_error' => $result['ok'] ? null : Str::limit($result['message'], 490)])->save();
        }

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    /** Ancien espace sans fichier : suppression (les fichiers du bucket ne sont pas touchés). */
    public function destroySpace(StorageDisk $disk): RedirectResponse
    {
        $this->authorize('storage.manage');
        if (in_array($disk->name, [$this->storage->mediaDisk(), $this->storage->documentsDisk()], true)) {
            return back()->withErrors(['disk' => 'Cet espace est utilisé : configurez d’abord un autre stockage.']);
        }
        if (MediaFile::query()->where('disk', $disk->name)->exists() || Document::query()->where('disk', $disk->name)->exists()) {
            return back()->withErrors(['disk' => 'Des fichiers sont encore enregistrés dans cet espace : migrez-les d’abord (php artisan storage:migrate).']);
        }
        $disk->delete();
        $this->flushStorage();
        $this->audit('storage.space_deleted', "Espace de stockage « {$disk->label} » supprimé");

        return back()->with('success', "Espace « {$disk->label} » supprimé. Les fichiers du bucket n’ont pas été modifiés.");
    }

    /** Réactiver un espace existant (ex. retour arrière après migration). */
    public function defaults(Request $request): RedirectResponse
    {
        $this->authorize('storage.manage');
        $available = $this->storage->available();
        $data = $request->validate([
            'media_disk' => ['required', Rule::in(array_keys($available))],
            'documents_disk' => ['required', Rule::in(array_keys($available))],
        ]);
        if ($this->storage->isPrivate($data['media_disk'])) {
            throw ValidationException::withMessages(['media_disk' => 'Le stockage public doit être un espace public (URL publiques).']);
        }
        if (! $this->storage->isPrivate($data['documents_disk'])) {
            throw ValidationException::withMessages(['documents_disk' => 'Le stockage privé doit être un espace privé : les documents ne sont jamais publics.']);
        }
        $before = [$this->storage->mediaDisk(), $this->storage->documentsDisk()];
        Settings::put(['storage_media_disk' => $data['media_disk'], 'storage_documents_disk' => $data['documents_disk']]);
        $this->flushStorage();
        $this->audit('storage.defaults', 'Espaces : public '.$data['media_disk'].', privé '.$data['documents_disk'], null, ['avant' => $before]);

        return back()->with('success', 'Espaces de stockage enregistrés.'.$this->migrationHint($before[0], $data['media_disk']));
    }

    /* ------------------------------------------------------------------ */
    /* Connexions                                                          */
    /* ------------------------------------------------------------------ */

    public function editConnection(StorageConnection $connection): View
    {
        $this->authorize('storage.manage');

        return view('admin.cms.storage.connection', ['connection' => $connection->load('disks')]);
    }

    /** Clés ou paramètres modifiés : chaque espace actif qui l'utilise est revérifié avant enregistrement. */
    public function updateConnection(Request $request, StorageConnection $connection): RedirectResponse|JsonResponse
    {
        $this->authorize('storage.manage');
        $this->fillConnection($connection, (array) $request->input('connection', []), 'connection.');

        foreach ($connection->disks()->where('is_active', true)->get() as $disk) {
            $result = $this->storage->diagnose($this->configFor($connection, $disk));
            if (! $result['ok']) {
                $result['message'] = "Espace « {$disk->label} » : ".$result['message'];

                return $this->refuse($request, $result);
            }
        }
        $connection->forceFill(['last_tested_at' => now(), 'last_test_ok' => true, 'last_error' => null])->save();
        $this->flushStorage();
        $this->audit('storage.connection', "Connexion de stockage « {$connection->label} » modifiée");

        return redirect()->route('admin.cms.storage.index')->with('success', "Connexion « {$connection->label} » enregistrée après vérification de ses espaces.");
    }

    public function destroyConnection(StorageConnection $connection): RedirectResponse
    {
        $this->authorize('storage.manage');
        if ($connection->disks()->exists()) {
            return back()->withErrors(['connection' => 'Cette connexion est utilisée par un espace de stockage.']);
        }
        $connection->forceFill(['credentials' => null])->save(); // clés effacées avant la suppression
        $connection->delete();
        $this->audit('storage.connection_deleted', "Connexion de stockage « {$connection->label} » supprimée");

        return back()->with('success', "Connexion « {$connection->label} » supprimée ; ses clés ont été effacées.");
    }

    /* ------------------------------------------------------------------ */

    /** @return array{0: string, 1: string, 2: string, 3: string} */
    private function role(string $role): array
    {
        abort_unless(isset(self::ROLES[$role]), 404);

        return self::ROLES[$role];
    }

    /**
     * Connexion et espace candidats (non enregistrés) à partir du formulaire.
     *
     * @return array{0: StorageConnection, 1: StorageDisk}
     */
    private function candidate(Request $request, string $role): array
    {
        [, , $mode, $label] = $this->role($role);
        $data = $request->validate([
            'connection_id' => ['required', 'string'],
            'bucket' => ['required', 'string', 'min:3', 'max:63', 'regex:/^[a-z0-9][a-z0-9.-]+[a-z0-9]$/'],
            'prefix' => ['nullable', 'string', 'max:190', 'regex:#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*/?$#', 'not_regex:#(^|/)\.\.?(/|$)#'],
            'public_url' => [$mode === 'public' ? 'nullable' : 'prohibited', 'url:https,http', 'max:255'],
            'cdn_url' => [$mode === 'public' ? 'nullable' : 'prohibited', 'url:https,http', 'max:255'],
            'signed_ttl' => [$mode === 'signed' ? 'nullable' : 'prohibited', 'integer', 'min:1', 'max:10080'],
        ], [
            'bucket.regex' => 'Nom de bucket invalide : minuscules, chiffres, points et tirets (3 à 63 caractères).',
            'prefix.regex' => 'Préfixe invalide : segments de lettres, chiffres, points, tirets ou soulignés, séparés par « / ».',
            'prefix.not_regex' => 'Préfixe invalide.',
        ], ['bucket' => 'bucket', 'prefix' => 'préfixe', 'public_url' => 'URL publique', 'cdn_url' => 'CDN', 'signed_ttl' => 'durée des URL signées']);

        if ($data['connection_id'] === 'new') {
            $connection = new StorageConnection;
            $this->fillConnection($connection, (array) $request->input('connection', []), 'connection.');
        } else {
            $connection = StorageConnection::query()->find((int) $data['connection_id'])
                ?? throw ValidationException::withMessages(['connection_id' => 'Connexion inconnue.']);
        }

        $prefix = trim((string) ($data['prefix'] ?? ''), '/');
        $this->assertSeparated($role, $connection, $data['bucket'], $prefix);

        $current = StorageDisk::query()->where('name', Settings::get(self::ROLES[$role][0]))->first();
        // L'espace actuel n'est modifié sur place que s'il ne contient encore aucun fichier,
        // ou si seul son mode de diffusion change : sinon, un nouvel espace est créé.
        $reusable = $current && $current->url_mode === $mode && ($current->sameLocation((int) $connection->id, $data['bucket'], $prefix) || ! $this->hasFiles($current->name));
        $disk = $reusable ? $current : new StorageDisk(['name' => $this->newName($role), 'driver' => 's3', 'url_mode' => $mode]);
        $disk->fill([
            'label' => $label.' — '.$data['bucket'].($prefix !== '' ? '/'.$prefix : ''),
            'bucket' => $data['bucket'],
            'root' => $prefix !== '' ? $prefix : null,
            'public_url' => $mode === 'public' ? ($data['public_url'] ?? null) : null,
            'cdn_url' => $mode === 'public' ? ($data['cdn_url'] ?? null) : null,
            'signed_ttl' => $mode === 'signed' ? (int) ($data['signed_ttl'] ?? 15) : 60,
            'url_mode' => $mode,
        ]);
        $disk->setRelation('server', $connection);

        return [$connection, $disk];
    }

    /**
     * Public et privé sur le même bucket : préfixes obligatoires, distincts et non imbriqués,
     * pour que la lecture publique d'un préfixe ne puisse jamais couvrir les fichiers privés.
     */
    private function assertSeparated(string $role, StorageConnection $connection, string $bucket, string $prefix): void
    {
        $other = StorageDisk::query()->with('server')->where('name', Settings::get(self::ROLES[$role === 'public' ? 'prive' : 'public'][0]))->first();
        if (! $other || $other->bucket !== $bucket || ! $other->server) {
            return;
        }
        if (! (($connection->exists && $other->connection_id === $connection->id) || $this->sameServer($other->server, $connection))) {
            return; // autre serveur : les buckets homonymes sont distincts
        }
        $mine = $prefix === '' ? '' : $prefix.'/';
        $theirs = $other->prefix() === '' ? '' : $other->prefix().'/';
        if ($mine === '' || $theirs === '' || str_starts_with($mine, $theirs) || str_starts_with($theirs, $mine)) {
            throw ValidationException::withMessages(['prefix' => "Le bucket « {$bucket} » est déjà utilisé par l’autre espace : choisissez un préfixe distinct et non imbriqué (ex. « public » et « private »). L’espace ".($role === 'public' ? 'privé' : 'public').' utilise '.($theirs === '' ? 'la racine du bucket' : "« {$theirs} »").'.']);
        }
    }

    private function sameServer(StorageConnection $a, StorageConnection $b): bool
    {
        return $a->endpoint === $b->endpoint && $a->region === $b->region && $a->provider === $b->provider;
    }

    private function fillConnection(StorageConnection $connection, array $input, string $prefix = ''): void
    {
        $provider = $input['provider'] ?? 'rustfs';
        [, $needsEndpoint, , $needsKeys] = StorageConnection::PROVIDERS[$provider] ?? StorageConnection::PROVIDERS['other'];
        $rules = [
            'label' => ['required', 'string', 'max:120'],
            'provider' => ['required', Rule::in(array_keys(StorageConnection::PROVIDERS))],
            'endpoint' => [$needsEndpoint ? 'required' : 'nullable', 'string', 'max:255', 'regex:#^(https?://)?[A-Za-z0-9.-]+(:\d{1,5})?/?$#'],
            'region' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'access_key' => [$needsKeys && ! $connection->hasCredential('access_key') ? 'required' : 'nullable', 'string', 'max:255'],
            'secret_key' => [$needsKeys && ! $connection->hasCredential('secret_key') ? 'required' : 'nullable', 'string', 'max:255'],
            'use_ssl' => ['nullable', 'boolean'],
            'use_path_style_endpoint' => ['nullable', 'boolean'],
        ];
        $validator = validator($input, $rules, [
            'endpoint.regex' => 'Endpoint invalide : nom d’hôte et port (ex. stockage.exemple.cm:9000), sans chemin.',
            'endpoint.required' => 'L’endpoint est obligatoire pour ce fournisseur.',
            'access_key.required' => 'L’access key est obligatoire pour ce fournisseur.',
            'secret_key.required' => 'La secret key est obligatoire pour ce fournisseur.',
        ], ['label' => 'nom de la connexion', 'provider' => 'fournisseur', 'endpoint' => 'endpoint', 'region' => 'région', 'access_key' => 'access key', 'secret_key' => 'secret key']);
        if ($validator->fails()) {
            throw ValidationException::withMessages(collect($validator->errors()->messages())->mapWithKeys(fn ($m, $k) => [$prefix.$k => $m])->all());
        }
        $data = $validator->validated();

        // « https://hote:port » : le schéma fixe l'option SSL ; on ne conserve que l'hôte et le port.
        $endpoint = trim((string) ($data['endpoint'] ?? ''), '/');
        $ssl = (bool) ($data['use_ssl'] ?? false);
        if (preg_match('#^(https?)://(.+)$#', $endpoint, $m)) {
            $ssl = $m[1] === 'https';
            $endpoint = $m[2];
        }
        $connection->fill([
            'label' => $data['label'],
            'provider' => $provider,
            'endpoint' => $needsEndpoint || $endpoint !== '' ? ($endpoint ?: null) : null,
            'use_ssl' => $endpoint === '' ? true : $ssl,
            'region' => $data['region'] ?: 'us-east-1',
            'use_path_style_endpoint' => $provider === 'aws' && $endpoint === '' ? false : (bool) ($data['use_path_style_endpoint'] ?? false),
        ]);
        $connection->mergeCredentials(['access_key' => $data['access_key'] ?? null, 'secret_key' => $data['secret_key'] ?? null]);
    }

    private function configFor(StorageConnection $connection, StorageDisk $disk): array
    {
        $disk->setRelation('server', $connection);

        return $disk->toDiskConfig();
    }

    private function refuse(Request $request, array $result): RedirectResponse|JsonResponse
    {
        $failures = collect($result['steps'])->where('status', 'fail')
            ->map(fn ($s) => \App\Services\Storage\StorageDiagnostics::CATEGORIES[$s['category']].' — '.$s['message'])->values()->all();
        $message = 'Configuration non enregistrée : '.($failures[0] ?? $result['message']);
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => ['diagnostic' => $failures ?: [$result['message']]], 'diagnostic' => $result], 422);
        }

        return back()->withInput($request->except(['connection.access_key', 'connection.secret_key', '_token', '_method']))
            ->withErrors(['diagnostic' => $message])->with('diagnostic', $result);
    }

    private function hasFiles(string $disk): bool
    {
        return MediaFile::query()->where('disk', $disk)->exists() || Document::query()->where('disk', $disk)->exists();
    }

    private function newName(string $role): string
    {
        $base = $role === 'public' ? 'public-espace' : 'private-espace';
        $name = $base;
        for ($i = 2; StorageDisk::query()->where('name', $name)->exists(); $i++) {
            $name = "{$base}-{$i}";
        }

        return $name;
    }

    private function migrationHint(string $before, string $after): string
    {
        return $before !== $after && $this->hasFiles($before)
            ? " Les fichiers existants restent sur « {$this->storage->label($before)} » et continuent d’être servis. Pour les déplacer : php artisan storage:migrate --from={$before} --to={$after} --dry-run, puis sans --dry-run."
            : '';
    }

    private function flushStorage(): void
    {
        $this->storage->flush();
        ContentSecurityPolicy::flush();
    }
}
