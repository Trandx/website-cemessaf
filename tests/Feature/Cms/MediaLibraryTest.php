<?php

namespace Tests\Feature\Cms;

use App\Enums\Role;
use App\Models\MediaFile;
use App\Models\MediaFolder;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** CMS › Médiathèque : envoi, métadonnées, dossiers, réutilisation, suppression protégée. */
class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function upload(?UploadedFile $file = null): MediaFile
    {
        $id = $this->postJson(route('admin.api.media.store'), ['file' => $file ?? $this->jpeg('affiche.jpg', 1200, 800), 'alt' => 'Affiche'])
            ->assertCreated()->json('data.id');

        return MediaFile::query()->findOrFail($id);
    }

    public function test_upload_indexes_metadata_and_never_exposes_system_paths(): void
    {
        $this->actingAs($this->user(Role::Editor));
        $file = $this->upload();

        $this->assertSame('image', $file->kind);
        $this->assertSame('public', $file->disk);
        $this->assertSame(1200, $file->width);
        $this->assertSame(64, strlen($file->checksum), 'empreinte SHA-256');
        Storage::disk('public')->assertExists($file->path.'-960.webp');

        $json = $this->getJson(route('admin.api.media.show', $file))->assertOk()
            ->assertJsonPath('data.name', 'affiche')->assertJsonPath('data.mime_type', 'image/webp')->json();
        $this->assertStringNotContainsString(storage_path(), json_encode($json));
        $this->getJson(route('admin.api.media.index', ['q' => 'affi', 'kind' => 'image']))->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_documents_and_unsafe_files_are_filtered(): void
    {
        $this->actingAs($this->user(Role::Editor));
        $pdf = UploadedFile::fake()->createWithContent('guide.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->postJson(route('admin.api.media.store'), ['file' => $pdf])->assertCreated()->assertJsonPath('data.kind', 'file')->assertJsonPath('data.mime_type', 'application/pdf');

        $php = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->postJson(route('admin.api.media.store'), ['file' => $php])->assertUnprocessable();
        $this->assertSame(0, MediaFile::query()->where('original_name', 'shell.php')->count());
    }

    public function test_folders_are_virtual_and_moves_keep_urls(): void
    {
        $this->actingAs($this->user(Role::Editor));
        $file = $this->upload();
        $folder = $this->postJson(route('admin.api.media.folders.store'), ['name' => 'Campagnes'])->assertCreated()->json('data.id');
        $this->postJson(route('admin.api.media.folders.store'), ['name' => 'Campagnes'])->assertUnprocessable();

        $this->postJson(route('admin.api.media.move'), ['ids' => [$file->id], 'folder_id' => $folder])->assertOk();
        $this->assertSame($folder, $file->fresh()->folder_id);
        $this->assertSame($file->path, $file->fresh()->path, 'aucun déplacement physique');

        $this->deleteJson(route('admin.api.media.folders.destroy', $folder))->assertOk();
        $this->assertNull($file->fresh()->folder_id);
        $this->assertSame(0, MediaFolder::query()->count());
    }

    public function test_library_image_is_reused_by_reference_and_protected_from_deletion(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $file = $this->upload();

        $this->post(route('admin.posts.store'), ['type' => 'news', 'title' => 'Journée de dépistage', 'status' => 'draft', 'cover_library' => $file->id])
            ->assertSessionHasNoErrors();
        $post = Post::query()->where('title', 'Journée de dépistage')->firstOrFail();
        $this->assertSame($file->path, $post->cover_path, 'même fichier, aucune copie');
        $this->assertSame(1, MediaFile::query()->count());

        $this->deleteJson(route('admin.api.media.destroy', $file))->assertStatus(409)->assertJsonCount(1, 'usages');
        Storage::disk('public')->assertExists($file->path.'-960.webp');

        $post->delete();
        $this->deleteJson(route('admin.api.media.destroy', $file))->assertOk();
        Storage::disk('public')->assertMissing($file->path.'-960.webp');
    }

    public function test_unknown_library_reference_is_rejected(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $this->post(route('admin.posts.store'), ['type' => 'news', 'title' => 'X', 'status' => 'draft', 'cover_library' => 999])
            ->assertSessionHasErrors('cover_library');
    }

    public function test_stable_file_url_redirects_to_the_current_disk(): void
    {
        $this->actingAs($this->user(Role::Editor));
        $file = $this->upload();
        auth()->logout();

        $this->get(route('files.show', ['path' => $file->path, 'taille' => 'md']))
            ->assertRedirect(Storage::disk('public')->url($file->path.'-960.webp'));
        $this->get(route('files.show', ['path' => 'inconnu/fichier']))->assertNotFound();
    }

    public function test_sync_indexes_existing_files_once(): void
    {
        foreach ([480, 960, 1600] as $w) {
            Storage::disk('public')->put("posts/2026/01/ancienne-{$w}.webp", 'x');
        }
        Storage::disk('public')->put('posts/2026/01/ancienne-social.jpg', 'x');

        $this->artisan('media:sync')->assertSuccessful();
        $this->artisan('media:sync')->assertSuccessful();
        $this->assertSame(1, MediaFile::query()->where('path', 'posts/2026/01/ancienne')->count());
        $this->assertSame(1, MediaFile::query()->count());
    }

    public function test_permissions(): void
    {
        $this->actingAs($this->user(Role::Contributor));
        $this->getJson(route('admin.api.media.index'))->assertOk();
        $this->postJson(route('admin.api.media.store'), ['file' => $this->jpeg()])->assertForbidden();
        $this->get(route('admin.cms.media.index'))->assertOk()->assertSee('data-media-library', false);
    }
}
