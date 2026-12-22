<?php

namespace Tests\Feature\Cms;

use App\Enums\Role;
use App\Models\Document;
use App\Models\MediaFile;
use App\Models\Post;
use App\Models\StorageConnection;
use App\Models\StorageDisk;
use App\Services\Storage\IamPolicy;
use App\Services\Storage\ObjectProbe;
use App\Services\Storage\StorageDiagnostics;
use App\Services\Storage\StorageManager;
use App\Support\ContentSecurityPolicy;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * CMS › Stockage : espaces public et privé, connexions réutilisables, champs facultatifs,
 * enregistrement après diagnostic, clés chiffrées, documents privés délivrés par URL signée,
 * politique IAM minimale, et migration (storage:migrate) entre disques.
 *
 * Le diagnostic S3 est simulé ici ; il est éprouvé contre un vrai serveur S3 avec IAM
 * dans StorageS3IntegrationTest (tests/s3/serveur_s3_iam.py).
 */
class StorageTest extends TestCase
{
    use RefreshDatabase;

    /** Résultat que renverra le diagnostic simulé. */
    private bool $diagnosticOk = true;

    protected function setUp(): void
    {
        parent::setUp();
        $test = $this;
        $this->app->instance(StorageDiagnostics::class, new class($test) extends StorageDiagnostics
        {
            public array $calls = [];

            public function __construct(private StorageTest $test) {}

            public function run(array $client, string $bucket, ?string $prefix, string $mode, array $publicBases = []): array
            {
                $this->calls[] = compact('client', 'bucket', 'prefix', 'mode', 'publicBases');
                $ok = $this->test->diagnosticWillSucceed();

                return ['ok' => $ok, 'ms' => 3, 'region' => 'us-east-1', 'message' => $ok ? 'Configuration validée.' : 'Permissions IAM — accès refusé : la permission s3:PutObject manque.',
                    'steps' => [['key' => 'put', 'label' => 'Téléverser', 'category' => 'iam', 'status' => $ok ? 'ok' : 'fail', 'message' => $ok ? 'ok' : 'Accès refusé : la permission s3:PutObject manque.']]];
            }
        });
        $this->actingAs($this->user(Role::Admin));
    }

    public function diagnosticWillSucceed(): bool
    {
        return $this->diagnosticOk;
    }

    private function newConnection(array $overrides = []): array
    {
        return ['connection_id' => 'new', 'connection' => array_merge([
            'label' => 'RustFS Douala', 'provider' => 'rustfs', 'endpoint' => 'https://stockage.cemessaf.test:9000', 'region' => 'us-east-1',
            'access_key' => 'AKIA-CMS', 'secret_key' => 'secret-tres-confidentiel', 'use_ssl' => '1', 'use_path_style_endpoint' => '1',
        ], $overrides)];
    }

    private function configurePublic(array $overrides = []): void
    {
        $this->put(route('admin.cms.storage.space.update', 'public'), array_merge(['provider' => 's3', 'bucket' => 'web-x', 'prefix' => 'public',
            'public_url' => 'https://fichiers.cemessaf.test', 'cdn_url' => 'https://cdn.cemessaf.test'], $this->newConnection(), $overrides))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.cms.storage.index'));
    }

    public function test_public_and_private_spaces_share_one_server_and_account_without_duplication(): void
    {
        $this->configurePublic();
        $connection = StorageConnection::query()->sole();
        $this->put(route('admin.cms.storage.space.update', 'prive'), ['provider' => 's3', 'connection_id' => (string) $connection->id, 'bucket' => 'web-x', 'prefix' => 'private'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, StorageConnection::query()->count(), 'une seule connexion, réutilisée');
        $storage = app(StorageManager::class);
        $public = config('filesystems.disks.'.$storage->mediaDisk());
        $private = config('filesystems.disks.'.$storage->documentsDisk());
        $this->assertSame(['web-x', 'public', 'public'], [$public['bucket'], $public['root'], $public['webx']['url_mode']]);
        $this->assertSame(['web-x', 'private', 'signed'], [$private['bucket'], $private['root'], $private['webx']['url_mode']]);
        $this->assertSame($public['endpoint'], $private['endpoint']);
        $this->assertSame('https://stockage.cemessaf.test:9000', $public['endpoint']);
        $this->assertSame($public['key'], $private['key']);
        $this->assertSame('https://cdn.cemessaf.test', $public['url'], 'le CDN sert les liens publics');
        $this->assertNull($private['url'], 'aucune URL publique pour l’espace privé');
        // Aucune ACL : l'exposition publique ne dépend pas des permissions du compte.
        $this->assertArrayNotHasKey('visibility', $public);
        $this->assertFalse($public['retain_visibility']);
        $this->assertSame(15, $private['webx']['signed_ttl']);
    }

    public function test_same_bucket_requires_distinct_and_non_nested_prefixes(): void
    {
        $this->configurePublic();
        $id = (string) StorageConnection::query()->value('id');
        foreach (['', 'public', 'public/documents'] as $prefix) {
            $this->put(route('admin.cms.storage.space.update', 'prive'), ['provider' => 's3', 'connection_id' => $id, 'bucket' => 'web-x', 'prefix' => $prefix])
                ->assertSessionHasErrors('prefix');
        }
        $this->assertSame('local', app(StorageManager::class)->documentsDisk());
    }

    public function test_spaces_can_use_different_buckets_or_servers(): void
    {
        $this->configurePublic();
        $this->put(route('admin.cms.storage.space.update', 'prive'), ['provider' => 's3', 'bucket' => 'web-x-prive']
            + $this->newConnection(['label' => 'Autre fournisseur', 'provider' => 'minio', 'endpoint' => 'minio.interne:9000', 'use_ssl' => '0']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, StorageConnection::query()->count());
        $private = config('filesystems.disks.'.app(StorageManager::class)->documentsDisk());
        $this->assertSame(['web-x-prive', null, 'http://minio.interne:9000'], [$private['bucket'], $private['root'], $private['endpoint']]);
    }

    public function test_required_and_optional_fields_depend_on_provider_and_space(): void
    {
        // Fournisseur S3 compatible : endpoint et clés obligatoires.
        $this->put(route('admin.cms.storage.space.update', 'public'), ['provider' => 's3', 'bucket' => 'web-x'] + $this->newConnection(['endpoint' => '', 'secret_key' => '']))
            ->assertSessionHasErrors(['connection.endpoint', 'connection.secret_key']);
        // Endpoint avec un chemin : refusé.
        $this->put(route('admin.cms.storage.space.update', 'public'), ['provider' => 's3', 'bucket' => 'web-x'] + $this->newConnection(['endpoint' => 'https://hote/chemin']))
            ->assertSessionHasErrors('connection.endpoint');
        // Champs propres à l'autre espace : refusés.
        $this->put(route('admin.cms.storage.space.update', 'prive'), ['provider' => 's3', 'bucket' => 'web-x-prive', 'public_url' => 'https://x.test'] + $this->newConnection())
            ->assertSessionHasErrors('public_url');
        $this->put(route('admin.cms.storage.space.update', 'public'), ['provider' => 's3', 'bucket' => 'web-x', 'signed_ttl' => 5] + $this->newConnection())
            ->assertSessionHasErrors('signed_ttl');
        // Amazon S3 : endpoint et clés facultatifs (point d'accès régional, rôle de l'instance).
        $this->put(route('admin.cms.storage.space.update', 'public'), ['provider' => 's3', 'bucket' => 'web-x']
            + $this->newConnection(['provider' => 'aws', 'endpoint' => '', 'access_key' => '', 'secret_key' => '', 'region' => 'eu-west-3']))
            ->assertSessionHasNoErrors();
        $config = config('filesystems.disks.'.app(StorageManager::class)->mediaDisk());
        $this->assertArrayNotHasKey('endpoint', $config);
        $this->assertSame('eu-west-3', $config['region']);
        $this->assertFalse($config['use_path_style_endpoint']);
        // URL d'endpoint saisie avec http:// : SSL désactivé, hôte conservé seul.
        $this->put(route('admin.cms.storage.space.update', 'prive'), ['provider' => 's3', 'bucket' => 'web-x-prive'] + $this->newConnection(['endpoint' => 'http://10.0.0.5:9000', 'use_ssl' => '1']))
            ->assertSessionHasNoErrors();
        $c = StorageConnection::query()->latest('id')->first();
        $this->assertSame(['10.0.0.5:9000', false], [$c->endpoint, $c->use_ssl]);
    }

    public function test_nothing_is_saved_when_the_diagnostic_fails(): void
    {
        $this->diagnosticOk = false;
        $this->putJson(route('admin.cms.storage.space.update', 'public'), ['provider' => 's3', 'bucket' => 'web-x'] + $this->newConnection())
            ->assertStatus(422)->assertJsonPath('diagnostic.ok', false)->assertJsonValidationErrors('diagnostic');
        $this->put(route('admin.cms.storage.space.update', 'public'), ['provider' => 's3', 'bucket' => 'web-x'] + $this->newConnection())
            ->assertSessionHasErrors('diagnostic')->assertSessionHas('diagnostic');
        $this->assertSame(0, StorageConnection::query()->count());
        $this->assertSame(0, StorageDisk::query()->count());
        $this->assertSame('public', app(StorageManager::class)->mediaDisk());
        $this->assertNull(session()->getOldInput('connection.secret_key'), 'les clés ne sont jamais renvoyées dans la session');
    }

    public function test_test_button_returns_the_classified_steps_without_saving(): void
    {
        $this->postJson(route('admin.cms.storage.space.test', 'public'), ['provider' => 's3', 'bucket' => 'web-x', 'prefix' => 'public'] + $this->newConnection())
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('steps.0.category', 'iam');
        $this->assertSame(0, StorageConnection::query()->count());
    }

    public function test_credentials_are_encrypted_never_displayed_and_wiped(): void
    {
        $this->configurePublic();
        $connection = StorageConnection::query()->sole();
        $raw = DB::table('storage_connections')->value('credentials');
        $this->assertStringNotContainsString('secret-tres-confidentiel', $raw);
        $this->assertSame('secret-tres-confidentiel', $connection->credential('secret_key'));
        $this->assertArrayNotHasKey('credentials', $connection->toArray());

        foreach ([route('admin.cms.storage.index'), route('admin.cms.storage.space', 'public'), route('admin.cms.storage.connection', $connection)] as $url) {
            $this->get($url)->assertOk()->assertDontSee('secret-tres-confidentiel')->assertDontSee('AKIA-CMS');
        }
        // Clés laissées vides : conservées ; espace revérifié avant enregistrement.
        $this->put(route('admin.cms.storage.connection.update', $connection), ['connection' => ['label' => 'RustFS', 'provider' => 'rustfs', 'endpoint' => 'stockage.cemessaf.test:9000', 'use_ssl' => '1', 'use_path_style_endpoint' => '1', 'access_key' => '', 'secret_key' => '']])
            ->assertSessionHasNoErrors();
        $this->assertSame('secret-tres-confidentiel', $connection->fresh()->credential('secret_key'));

        // Une connexion utilisée ne se supprime pas ; libérée, ses clés sont effacées.
        $this->delete(route('admin.cms.storage.connection.destroy', $connection))->assertSessionHasErrors('connection');
        $this->put(route('admin.cms.storage.space.update', 'public'), ['provider' => 'local'])->assertRedirect();
        StorageDisk::query()->delete();
        $this->delete(route('admin.cms.storage.connection.destroy', $connection))->assertSessionHasNoErrors();
        $this->assertSame(0, StorageConnection::query()->count());
    }

    public function test_changing_the_location_keeps_the_previous_space_while_it_holds_files(): void
    {
        $this->configurePublic();
        $first = app(StorageManager::class)->mediaDisk();
        MediaFile::query()->create(['disk' => $first, 'path' => 'media/a', 'kind' => 'image', 'name' => 'a', 'mime_type' => 'image/webp', 'size' => 10]);

        $this->put(route('admin.cms.storage.space.update', 'public'), ['provider' => 's3', 'connection_id' => (string) StorageConnection::query()->value('id'), 'bucket' => 'web-x-2', 'prefix' => 'public'])
            ->assertSessionHasNoErrors()->assertSessionHas('success', fn ($m) => str_contains($m, "--from={$first}"));
        $this->assertNotSame($first, app(StorageManager::class)->mediaDisk());
        $this->assertTrue(app(StorageManager::class)->exists($first), 'l’ancien espace reste servi');
        $this->assertSame(2, StorageDisk::query()->count());
    }

    public function test_private_documents_are_only_delivered_through_short_signed_urls(): void
    {
        $this->configurePublic();
        $this->put(route('admin.cms.storage.space.update', 'prive'), ['provider' => 's3', 'connection_id' => (string) StorageConnection::query()->value('id'), 'bucket' => 'web-x', 'prefix' => 'private', 'signed_ttl' => 10])
            ->assertSessionHasNoErrors();
        $disk = app(StorageManager::class)->documentsDisk();
        $post = Post::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);
        $document = Document::query()->forceCreate(['documentable_type' => $post->getMorphClass(), 'documentable_id' => $post->id, 'disk' => $disk, 'path' => 'documents/2026/rapport.pdf',
            'title' => 'Rapport', 'original_name' => 'Rapport annuel.pdf', 'mime_type' => 'application/pdf', 'size' => 100]);
        auth()->logout();

        $location = $this->get(route('documents.download', $document))->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://stockage.cemessaf.test:9000/web-x/private/documents/2026/rapport.pdf?', $location);
        $this->assertStringContainsString('X-Amz-Signature=', $location);
        $this->assertStringContainsString('X-Amz-Expires=600', $location);
        $this->assertStringContainsString('response-content-disposition=attachment', $location);

        $post->update(['status' => 'draft']);
        $this->get(route('documents.download', $document))->assertNotFound();
    }

    public function test_csp_allows_public_space_origins_but_never_the_private_one(): void
    {
        $this->configurePublic();
        $this->put(route('admin.cms.storage.space.update', 'prive'), ['provider' => 's3', 'bucket' => 'web-x-prive']
            + $this->newConnection(['label' => 'Privé', 'endpoint' => 'prive.cemessaf.test']))->assertSessionHasNoErrors();
        ContentSecurityPolicy::flush();
        auth()->logout();
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression('#img-src [^;]*https://cdn\.cemessaf\.test#', $csp);
        $this->assertMatchesRegularExpression('#img-src [^;]*https://fichiers\.cemessaf\.test#', $csp);
        $this->assertStringNotContainsString('prive.cemessaf.test', $csp);
    }

    public function test_storage_pages_require_the_storage_permission(): void
    {
        $this->actingAs($this->user(Role::Editor));
        $this->get(route('admin.cms.storage.index'))->assertForbidden();
        $this->get(route('admin.cms.storage.space', 'public'))->assertForbidden();
        $this->postJson(route('admin.cms.storage.space.test', 'public'), [])->assertForbidden();
    }

    public function test_suggested_iam_policy_is_minimal_and_prefix_scoped(): void
    {
        $policy = IamPolicy::account([['bucket' => 'web-x', 'prefix' => 'public', 'public' => true], ['bucket' => 'web-x', 'prefix' => 'private', 'public' => false]]);
        $actions = collect($policy['Statement'])->flatMap(fn ($s) => $s['Action'])->unique()->sort()->values()->all();
        $this->assertSame(['s3:DeleteObject', 's3:GetBucketLocation', 's3:GetObject', 's3:ListBucket', 's3:PutObject'], $actions);
        $this->assertSame(['arn:aws:s3:::web-x/public/*', 'arn:aws:s3:::web-x/private/*'], $policy['Statement'][1]['Resource']);
        $this->assertStringNotContainsString('s3:*', IamPolicy::json($policy));
        $this->assertSame(['arn:aws:s3:::web-x/public/*'], IamPolicy::publicRead('web-x', 'public')['Statement'][0]['Resource']);
    }

    public function test_etag_is_only_used_as_md5_for_single_part_uploads(): void
    {
        $this->assertSame('9e107d9d372bb6826bd81d3542a419d6', ObjectProbe::md5FromEtag('"9e107d9d372bb6826bd81d3542a419d6"'));
        $this->assertNull(ObjectProbe::md5FromEtag('"d41d8cd98f00b204e9800998ecf8427e-3"'), 'ETag multipart');
        $this->assertNull(ObjectProbe::md5FromEtag(''));
    }

    /* ------------------------------------------------------------------ */
    /* storage:migrate entre disques locaux (le cas S3 : StorageS3IntegrationTest) */
    /* ------------------------------------------------------------------ */

    private function localTarget(): string
    {
        $root = storage_path('framework/testing/disks/cible/racine-inexistante');
        File::deleteDirectory(dirname($root));
        config(['filesystems.disks.cible' => ['driver' => 'local', 'root' => $root, 'throw' => true, 'webx' => ['url_mode' => 'public']]]);
        Storage::forgetDisk('cible');

        return $root;
    }

    public function test_dry_run_is_non_destructive_and_reports_each_category(): void
    {
        Storage::fake('public');
        $root = $this->localTarget();
        Storage::disk('public')->put('gallery/2026/12/a-1600.webp', str_repeat('a', 2048));
        Storage::disk('public')->put('gallery/2026/12/b-1600.webp', 'b');
        Storage::disk('public')->put('.gitignore', '*');
        File::ensureDirectoryExists($root.'/gallery/2026/12');
        File::put($root.'/gallery/2026/12/b-1600.webp', 'B-different');

        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible', '--dry-run' => true])
            ->expectsOutputToContain('[SIMULATION')
            ->expectsOutputToContain('1 à transférer')
            ->assertExitCode(1); // 1 fichier différent : anomalie signalée, rien n'est modifié

        $this->assertFileDoesNotExist($root.'/gallery/2026/12/a-1600.webp');
        $this->assertSame('B-different', File::get($root.'/gallery/2026/12/b-1600.webp'));
        $this->assertSame(0, DB::table('storage_migration_items')->count(), 'aucune écriture, pas même dans le journal');
    }

    public function test_migration_creates_directories_verifies_and_resumes(): void
    {
        Storage::fake('public');
        $root = $this->localTarget();
        Storage::disk('public')->put('posts/2026/01/a-960.webp', str_repeat('a', 2048));
        Storage::disk('public')->put('posts/2026/01/sous/dossier/b.pdf', 'b');
        MediaFile::query()->create(['disk' => 'public', 'path' => 'posts/2026/01/a', 'kind' => 'image', 'name' => 'a', 'mime_type' => 'image/webp', 'size' => 2048]);

        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible'])->assertSuccessful();
        $this->assertSame(str_repeat('a', 2048), File::get($root.'/posts/2026/01/a-960.webp'), 'racine et répertoires créés automatiquement');
        $this->assertSame('b', File::get($root.'/posts/2026/01/sous/dossier/b.pdf'));
        $this->assertSame(2, DB::table('storage_migration_items')->where('status', 'migrated')->count());
        $this->assertSame(hash('sha256', str_repeat('a', 2048)), DB::table('storage_migration_items')->where('path', 'posts/2026/01/a-960.webp')->value('checksum'));

        // Reprise : rien n'est réécrit.
        $before = filemtime($root.'/posts/2026/01/a-960.webp');
        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible', '--dry-run' => true])->expectsOutputToContain('0 à transférer')->assertSuccessful();
        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible'])->assertSuccessful();
        clearstatcache();
        $this->assertSame($before, filemtime($root.'/posts/2026/01/a-960.webp'));
        Storage::disk('public')->assertExists('posts/2026/01/a-960.webp'); // sources conservées

        // Fichier différent sur la cible : signalé, remplacé seulement avec --force.
        File::put($root.'/posts/2026/01/a-960.webp', 'corrompu');
        DB::table('storage_migration_items')->delete();
        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible'])->assertExitCode(1);
        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible', '--force' => true])->assertSuccessful();
        $this->assertSame(str_repeat('a', 2048), File::get($root.'/posts/2026/01/a-960.webp'));
        File::deleteDirectory(dirname($root));
    }

    public function test_private_files_never_go_to_a_public_space(): void
    {
        $this->localTarget();
        $this->artisan('storage:migrate', ['--from' => ['local'], '--to' => 'cible'])->assertExitCode(2);
        $this->artisan('storage:migrate', ['--to' => 'cible'])->assertExitCode(2); // défaut : public + local
        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'inconnu'])->assertExitCode(2);
    }
}
