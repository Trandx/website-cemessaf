<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Album;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Site;
use App\Models\Slide;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs($this->user(Role::Admin));
    }

    public function test_dashboard_shows_key_figures(): void
    {
        Post::factory()->count(2)->create();
        Post::factory()->event()->create();
        $this->get('/admin')->assertOk()->assertSee('Actualités')->assertSee('Événements')->assertSee('Pages');
    }

    public function test_page_crud_with_cover_image(): void
    {
        $this->post(route('admin.pages.store'), [
            'title' => 'Historique', 'section' => 'institution', 'status' => 'published', 'body' => "## Origines\n\nTexte.",
            'cover' => $this->jpeg(),
        ])->assertRedirect();

        $page = Page::query()->where('title', 'Historique')->firstOrFail();
        $this->assertSame('historique', $page->slug);
        Storage::disk('public')->assertExists($page->cover_path.'-960.webp');
        $this->get(route('institution.show', $page))->assertOk()->assertSee('<h2>Origines</h2>', false);

        $this->put(route('admin.pages.update', $page), ['title' => 'Notre histoire', 'section' => 'institution', 'status' => 'draft', 'remove_cover' => '1'])->assertRedirect();
        $this->assertNull($page->fresh()->cover_path);
        Storage::disk('public')->assertMissing($page->cover_path.'-960.webp');
        $this->get(route('institution.show', $page))->assertNotFound();

        $this->delete(route('admin.pages.destroy', $page))->assertRedirect();
        $this->assertModelMissing($page);
    }

    public function test_post_and_event_crud(): void
    {
        $category = Category::create(['name' => 'Prévention']);
        $site = Site::factory()->create();
        $this->post(route('admin.posts.store'), [
            'type' => 'event', 'title' => 'Campagne de dépistage', 'status' => 'published', 'category_id' => $category->id, 'site_id' => $site->id,
            'event_starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'event_location' => 'Douala',
        ])->assertRedirect();
        $event = Post::query()->where('title', 'Campagne de dépistage')->firstOrFail();
        $this->assertTrue($event->isEvent());
        $this->get('/evenements')->assertSee('Campagne de dépistage');

        $this->post(route('admin.posts.store'), ['type' => 'event', 'title' => 'Sans date', 'status' => 'draft'])->assertSessionHasErrors('event_starts_at');
    }

    public function test_service_is_attached_to_sites_and_documents(): void
    {
        $sites = Site::factory()->count(2)->create();
        $pdf = UploadedFile::fake()->createWithContent('tarifs.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->post(route('admin.services.store'), [
            'kind' => 'service', 'title' => 'Orthoptie', 'summary' => 'Rééducation visuelle.', 'status' => 'published',
            'sites' => $sites->pluck('id')->all(), 'documents' => [$pdf], 'document_titles' => ['Grille tarifaire'],
        ])->assertRedirect();

        $service = Service::query()->where('title', 'Orthoptie')->firstOrFail();
        $this->assertCount(2, $service->sites);
        $doc = $service->documents()->firstOrFail();
        $this->assertSame('Grille tarifaire', $doc->title);
        Storage::disk('local')->assertExists($doc->path);
        $this->get(route('documents.download', $doc))->assertOk();

        $service->update(['status' => 'draft']);
        $this->get(route('documents.download', $doc))->assertNotFound(); // document d'un contenu non publié
    }

    public function test_activity_kind(): void
    {
        $this->post(route('admin.services.store'), ['kind' => 'activity', 'title' => 'Journée portes ouvertes', 'summary' => 'Visite.', 'status' => 'published'])->assertRedirect();
        $this->get('/activites')->assertSee('Journée portes ouvertes');
        $this->get('/services')->assertDontSee('Journée portes ouvertes');
    }

    public function test_video_from_youtube_url(): void
    {
        $this->post(route('admin.videos.store'), ['title' => 'Présentation', 'youtube' => 'https://youtu.be/aqz-KE-bpKQ', 'status' => 'published'])->assertRedirect();
        $video = Video::query()->where('title', 'Présentation')->firstOrFail();
        $this->assertSame('aqz-KE-bpKQ', $video->youtube_id);
        $this->get(route('videos.show', $video))->assertOk()->assertSee('data-yt="aqz-KE-bpKQ"', false);

        $this->post(route('admin.videos.store'), ['title' => 'Mauvaise', 'youtube' => 'https://vimeo.com/1', 'status' => 'draft'])->assertSessionHasErrors('youtube');
        $this->post(route('admin.videos.store'), ['title' => 'Sans URL', 'status' => 'published'])->assertSessionHasErrors('youtube');
    }

    public function test_slide_crud_and_safe_links(): void
    {
        $this->post(route('admin.slides.store'), ['placement' => 'home', 'title' => 'Bienvenue', 'status' => 'published', 'image' => $this->jpeg(), 'cta_label' => 'Voir', 'cta_url' => '/services'])->assertRedirect();
        $this->assertDatabaseHas('slides', ['title' => 'Bienvenue']);
        $this->get('/')->assertSee('Bienvenue');

        $this->post(route('admin.slides.store'), ['placement' => 'home', 'title' => 'Piège', 'status' => 'draft', 'image' => $this->jpeg(), 'cta_label' => 'Clic', 'cta_url' => 'javascript:alert(1)'])->assertSessionHasErrors('cta_url');
        $slide = Slide::query()->first();
        $this->delete(route('admin.slides.destroy', $slide))->assertRedirect();
        $this->assertModelMissing($slide);
    }

    public function test_album_photos_upload_caption_cover_and_delete(): void
    {
        $this->post(route('admin.albums.store'), ['title' => 'Inauguration', 'status' => 'published'])->assertRedirect();
        $album = Album::query()->where('title', 'Inauguration')->firstOrFail();

        $this->post(route('admin.albums.photos.store', $album), ['photos' => [$this->jpeg('a.jpg'), $this->jpeg('b.jpg', 1200, 800)]])->assertRedirect();
        $this->assertCount(2, $album->photos);
        [$first, $second] = $album->fresh()->photos;
        Storage::disk('public')->assertExists($second->path.'-480.webp');

        $this->patch(route('admin.photos.update', $second), ['caption' => 'Ruban coupé', 'alt' => 'Deux personnes coupent un ruban'])->assertRedirect();
        $this->post(route('admin.photos.cover', $second))->assertRedirect();
        $this->assertTrue($album->fresh()->cover->is($second));
        $this->get(route('gallery.show', $album))->assertSee('Ruban coupé');

        $this->delete(route('admin.photos.destroy', $first))->assertRedirect();
        Storage::disk('public')->assertMissing($first->path.'-480.webp');
    }

    public function test_site_update_parses_lines(): void
    {
        $site = Site::factory()->create();
        $this->put(route('admin.sites.update', $site), [
            'name' => 'CEMESSAF Test', 'city' => 'Kribi', 'address' => 'Rue 1', 'is_active' => '1',
            'phones_text' => "+237 600 00 00 01\n+237 600 00 00 02", 'emails_text' => 'a@example.com',
            'opening_hours_text' => "Lundi – vendredi : 08:00 – 17:00\nSamedi : 08:00 – 12:00", 'specialties_text' => 'Ophtalmologie',
        ])->assertRedirect();
        $site->refresh();
        $this->assertCount(2, $site->phones);
        $this->assertSame(['days' => 'Samedi', 'hours' => '08:00 – 12:00'], $site->opening_hours[1]);

        $this->put(route('admin.sites.update', $site), ['name' => 'X', 'city' => 'Y', 'address' => 'Z', 'emails_text' => 'pas-un-email'])->assertSessionHasErrors('emails.0');
    }

    public function test_markdown_preview_uses_safe_renderer(): void
    {
        $this->postJson(route('admin.markdown.preview'), ['markdown' => "**gras** <script>x</script>"])
            ->assertOk()->assertJsonPath('html', fn ($html) => str_contains($html, '<strong>gras</strong>') && ! str_contains($html, '<script>'));
    }

    public function test_settings_update(): void
    {
        $general = ['site_name' => 'CEMESSAF', 'site_locale' => 'fr', 'site_timezone' => 'Africa/Douala', 'youtube_channel_url' => 'https://www.youtube.com/@cemessaf'];
        $this->put(route('admin.site.settings.update', 'general'), $general)->assertRedirect(route('admin.site.settings', 'general'));
        $this->put(route('admin.site.identity.update'), ['site_full_name' => 'Centre Médical Spécialisé Sans Frontières', 'tagline' => 'Nouveau slogan'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Nouveau slogan');
        $this->put(route('admin.site.settings.update', 'general'), ['youtube_channel_url' => 'https://evil.test'] + $general)->assertSessionHasErrors('youtube_channel_url');
        // L'ancienne adresse des paramètres mène à Site web › Général.
        $this->get(route('admin.settings.edit'))->assertRedirect('/admin/site/parametres/general');
    }
}
