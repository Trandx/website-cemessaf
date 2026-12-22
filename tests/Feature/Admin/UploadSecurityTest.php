<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Album;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs($this->user(Role::Editor));
    }

    public function test_php_file_disguised_as_image_is_rejected(): void
    {
        $fake = UploadedFile::fake()->createWithContent('photo.jpg', '<?php system($_GET["c"]); ?>');
        $album = Album::factory()->create();
        $this->post(route('admin.albums.photos.store', $album), ['photos' => [$fake]])->assertSessionHasErrors('photos.0');
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_svg_and_oversized_images_are_rejected(): void
    {
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');
        $big = UploadedFile::fake()->image('big.jpg', 1000, 800)->size(9000);
        $this->post(route('admin.pages.store'), ['title' => 'A', 'section' => 'institution', 'status' => 'draft', 'cover' => $svg])->assertSessionHasErrors('cover');
        $this->post(route('admin.pages.store'), ['title' => 'B', 'section' => 'institution', 'status' => 'draft', 'cover' => $big])->assertSessionHasErrors('cover');
    }

    public function test_stored_images_get_unpredictable_names_and_no_original_is_kept(): void
    {
        $this->post(route('admin.pages.store'), ['title' => 'Image', 'section' => 'institution', 'status' => 'draft', 'cover' => $this->jpeg('Mon fichier.jpg')]);
        $files = Storage::disk('public')->allFiles();
        $this->assertCount(3, $files);
        foreach ($files as $file) {
            $this->assertMatchesRegularExpression('#^pages/\d{4}/\d{2}/[0-9a-f-]{36}-(480|960|1600)\.webp$#', $file);
        }
    }

    public function test_executable_documents_are_rejected(): void
    {
        $php = UploadedFile::fake()->createWithContent('rapport.pdf', '<?php echo 1; ?>');
        $this->post(route('admin.pages.store'), ['title' => 'Docs', 'section' => 'institution', 'status' => 'draft', 'documents' => [$php]])->assertSessionHasErrors('documents.0');
    }

    public function test_documents_are_stored_outside_the_public_web_root(): void
    {
        $pdf = UploadedFile::fake()->createWithContent('guide.pdf', "%PDF-1.4\n%%EOF");
        $this->post(route('admin.pages.store'), ['title' => 'Guide', 'section' => 'institution', 'status' => 'draft', 'documents' => [$pdf]]);
        $doc = Page::query()->where('title', 'Guide')->first()->documents()->first();
        Storage::disk('local')->assertExists($doc->path);
        Storage::disk('public')->assertMissing($doc->path);
        $this->assertStringNotContainsString('guide', $doc->path);
    }

    public function test_public_storage_disables_script_execution(): void
    {
        $this->assertFileExists(storage_path('app/public/.htaccess'));
        $this->assertStringContainsString('php_flag engine off', file_get_contents(storage_path('app/public/.htaccess')));
    }
}
