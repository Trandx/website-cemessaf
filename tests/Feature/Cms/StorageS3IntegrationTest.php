<?php

namespace Tests\Feature\Cms;

use App\Enums\Role;
use App\Models\Document;
use App\Models\MediaFile;
use App\Models\Post;
use App\Models\StorageConnection;
use App\Services\MediaService;
use App\Services\Storage\StorageDiagnostics;
use App\Services\Storage\StorageManager;
use Aws\S3\S3Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Intégration contre un vrai serveur S3 appliquant l'IAM, avec les seules permissions de la
 * politique de référence. Lancement : bash tests/s3/tester.sh (démarre le serveur de test,
 * crée les comptes et exporte les variables S3_TEST_*). Ignoré sans S3_TEST_ENDPOINT.
 */
class StorageS3IntegrationTest extends TestCase
{
    use RefreshDatabase;

    private string $endpoint;

    protected function setUp(): void
    {
        parent::setUp();
        if (! env('S3_TEST_ENDPOINT')) {
            $this->markTestSkipped('S3_TEST_ENDPOINT non défini : lancez bash tests/s3/tester.sh.');
        }
        $this->endpoint = env('S3_TEST_ENDPOINT');
        Http::preventStrayRequests(false);
    }

    private function client(string $key = 'S3_TEST_KEY', string $secret = 'S3_TEST_SECRET', ?string $endpoint = null): array
    {
        return ['key' => env($key), 'secret' => env($secret), 'region' => 'us-east-1', 'endpoint' => $endpoint ?? $this->endpoint, 'use_path_style_endpoint' => true];
    }

    private function steps(array $result): array
    {
        return collect($result['steps'])->mapWithKeys(fn ($s) => [$s['key'] => $s['status'].':'.$s['category']])->all();
    }

    public function test_diagnostic_distinguishes_network_credentials_iam_and_bucket_errors(): void
    {
        $diag = app(StorageDiagnostics::class);

        $ok = $diag->run($this->client(), 'web-x', 'public', 'public');
        $this->assertTrue($ok['ok'], $ok['message']);
        $this->assertSame(['config', 'bucket', 'region', 'put', 'get', 'exposure', 'delete'], array_keys($this->steps($ok)));

        $private = $diag->run($this->client(), 'web-x', 'private', 'signed');
        $this->assertTrue($private['ok']);
        $this->assertSame('ok:exposition', $this->steps($private)['exposure'], 'requête anonyme refusée');

        $this->assertSame('fail:identifiants', $this->steps($diag->run(['secret' => 'faux'] + $this->client(), 'web-x', 'public', 'public'))['bucket']);
        $this->assertSame('fail:identifiants', $this->steps($diag->run(['key' => 'AKIAINCONNUE00000000'] + $this->client(), 'web-x', 'public', 'public'))['bucket']);
        $this->assertSame('fail:iam', $this->steps($diag->run($this->client('S3_TEST_KEY_NO_LIST', 'S3_TEST_SECRET_NO_LIST'), 'web-x', 'public', 'public'))['bucket']);
        $this->assertSame('fail:iam', $this->steps($diag->run($this->client('S3_TEST_KEY_NO_READ', 'S3_TEST_SECRET_NO_READ'), 'web-x', 'public', 'public'))['get']);
        $this->assertSame('fail:reseau', $this->steps($diag->run($this->client(endpoint: 'http://127.0.0.1:1'), 'web-x', 'public', 'public'))['bucket']);
        $absent = $diag->run($this->client(), 'bucket-absent', null, 'public');
        $this->assertFalse($absent['ok']);
        $this->assertStringContainsString('nom du bucket', $absent['message']);
    }

    public function test_private_space_exposed_to_anonymous_reads_is_refused(): void
    {
        if (! env('S3_TEST_OPEN_ENDPOINT')) {
            $this->markTestSkipped('S3_TEST_OPEN_ENDPOINT (serveur sans contrôle d’accès) non défini.');
        }
        $result = app(StorageDiagnostics::class)->run($this->client(endpoint: env('S3_TEST_OPEN_ENDPOINT')), 'web-x-ouvert', 'private', 'signed');
        $this->assertFalse($result['ok']);
        $this->assertSame('fail:exposition', $this->steps($result)['exposure']);

        // Même serveur, bucket non public : l'espace privé est accepté et le lien signé délivré
        // par le site fonctionne (le serveur de test avec IAM ne gère pas les URL présignées).
        $ok = app(StorageDiagnostics::class)->run($this->client(endpoint: env('S3_TEST_OPEN_ENDPOINT')), 'web-x-signe', 'private', 'signed');
        $this->assertTrue($ok['ok'], $ok['message']);
        config(['filesystems.disks.prive-test' => \App\Models\StorageDisk::s3Config($this->client(endpoint: env('S3_TEST_OPEN_ENDPOINT')), 'web-x-signe', 'private', ['label' => 'Privé', 'url_mode' => 'signed', 'signed_ttl' => 5])]);
        Storage::disk('prive-test')->put('documents/a.pdf', 'contenu privé');
        $signed = app(StorageManager::class)->deliver('prive-test', 'documents/a.pdf', 'Rapport annuel.pdf', 'application/pdf')->headers->get('Location');
        $response = Http::get($signed);
        $this->assertSame('contenu privé', $response->body());
        $this->assertStringContainsString('attachment', (string) $response->header('Content-Disposition'));
        $this->assertSame(403, Http::get(strtok($signed, '?'))->status(), 'sans signature : refusé');
    }

    public function test_cms_works_end_to_end_with_minimal_iam_on_one_server(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $connection = ['label' => 'RustFS de test', 'provider' => 'rustfs', 'endpoint' => $this->endpoint, 'region' => 'us-east-1',
            'access_key' => env('S3_TEST_KEY'), 'secret_key' => env('S3_TEST_SECRET'), 'use_path_style_endpoint' => '1'];
        $this->put(route('admin.cms.storage.space.update', 'public'), ['provider' => 's3', 'connection_id' => 'new', 'connection' => $connection, 'bucket' => 'web-x', 'prefix' => 'public'])
            ->assertSessionHasNoErrors();
        $this->put(route('admin.cms.storage.space.update', 'prive'), ['provider' => 's3', 'connection_id' => (string) StorageConnection::query()->value('id'), 'bucket' => 'web-x', 'prefix' => 'private'])
            ->assertSessionHasNoErrors();

        // Envoi d'une image dans le stockage public et d'un document dans le stockage privé.
        $media = app(MediaService::class);
        $stored = $media->storeImage($this->jpeg('affiche.jpg', 1200, 800), 'posts');
        $file = MediaFile::query()->where('path', $stored['path'])->firstOrFail();
        $this->assertSame(app(StorageManager::class)->mediaDisk(), $stored['disk']);
        $raw = new S3Client(['version' => 'latest'] + array_filter([
            'region' => 'us-east-1', 'endpoint' => $this->endpoint, 'use_path_style_endpoint' => true,
            'credentials' => ['key' => env('S3_TEST_KEY'), 'secret' => env('S3_TEST_SECRET')],
        ]));
        $this->assertSame(1, (int) $raw->listObjectsV2(['Bucket' => 'web-x', 'Prefix' => 'public/'.$file->path.'-960.webp'])->get('KeyCount'));

        $post = Post::factory()->create();
        $doc = $media->storeDocument(\Illuminate\Http\UploadedFile::fake()->createWithContent('rapport.pdf', "%PDF-1.4\n%%EOF"));
        $document = Document::query()->forceCreate(['documentable_type' => $post->getMorphClass(), 'documentable_id' => $post->id, 'disk' => $doc['disk'], 'path' => $doc['path'],
            'title' => 'Rapport', 'original_name' => 'rapport.pdf', 'mime_type' => 'application/pdf', 'size' => 14]);
        $this->assertSame(app(StorageManager::class)->documentsDisk(), $document->disk);
        $this->assertSame(1, (int) $raw->listObjectsV2(['Bucket' => 'web-x', 'Prefix' => 'private/'.$document->path])->get('KeyCount'));

        // Le document n'est accessible que par l'URL signée délivrée après autorisation.
        $signed = $this->get(route('documents.download', $document))->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('X-Amz-Signature=', $signed);
        $this->assertStringContainsString('X-Amz-Expires=900', $signed);
        $this->assertFalse(Http::get(strtok($signed, '?'))->successful(), 'aucun accès direct sans signature');

        // Suppression : s3:DeleteObject suffit.
        $media->deleteImage($file->path);
        $this->assertSame(0, (int) $raw->listObjectsV2(['Bucket' => 'web-x', 'Prefix' => 'public/'.$file->path])->get('KeyCount'));
    }

    public function test_migration_dry_run_has_no_false_failures_then_migrates_and_resumes(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('gallery/2026/12/e6ede332-1600.webp', str_repeat('x', 4096));
        Storage::disk('public')->put('gallery/2026/12/9b7aae95-1600.webp', str_repeat('y', 1024));
        config(['filesystems.disks.cible-s3' => \App\Models\StorageDisk::s3Config($this->client(), 'web-x', 'public/migration-'.uniqid(), ['label' => 'Cible', 'url_mode' => 'public'])]);

        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible-s3', '--dry-run' => true])
            ->expectsOutputToContain('2 à transférer, 0 déjà présents, 0 différents, 0 ignorés, 0 anomalies')->assertSuccessful();
        $this->assertSame(0, DB::table('storage_migration_items')->count());

        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible-s3'])->expectsOutputToContain('2 transférés')->assertSuccessful();
        $target = Storage::disk('cible-s3');
        $this->assertSame(str_repeat('x', 4096), $target->get('gallery/2026/12/e6ede332-1600.webp'));
        $this->assertSame(2, DB::table('storage_migration_items')->where('status', 'migrated')->count());

        DB::table('storage_migration_items')->delete(); // sans journal : l'état est relu sur la cible
        $this->artisan('storage:migrate', ['--from' => ['public'], '--to' => 'cible-s3', '--dry-run' => true])
            ->expectsOutputToContain('0 à transférer, 2 déjà présents')->assertSuccessful();
    }
}
