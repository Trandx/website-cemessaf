<?php

namespace Tests\Feature\Public;

use App\Models\Album;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Site;
use App\Models\Slide;
use App\Models\Video;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_public_pages_respond(): void
    {
        foreach (['/', '/le-cemessaf', '/le-cemessaf/vision-et-missions', '/nos-centres', '/nos-centres/yaounde', '/nos-centres/douala',
            '/services', '/services/ophtalmologie', '/activites', '/actualites', '/evenements', '/galerie', '/galerie/ophtalmologie',
            '/videos', '/contact', '/informations/confidentialite', '/sitemap.xml', '/robots.txt'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_home_shows_both_sites_and_real_contact_details(): void
    {
        $this->get('/')
            ->assertSee('Notre souci, c’est votre santé.', false)
            ->assertSee('+237 679 31 30 61')
            ->assertSee('+237 691 81 02 18')
            ->assertSee('Mvog-Ada')
            ->assertSee('Bonamoussadi');
    }

    public function test_site_page_has_map_and_structured_data(): void
    {
        $this->get('/nos-centres/douala')
            ->assertSee('openstreetmap.org/export/embed.html', false)
            ->assertSee('"@type":"MedicalClinic"', false)
            ->assertSee('Lundi – samedi');
    }

    public function test_draft_and_scheduled_content_is_not_public(): void
    {
        $this->get('/le-cemessaf/historique')->assertNotFound(); // brouillon du seeder

        $scheduled = Post::factory()->create(['published_at' => now()->addDay()]);
        $draft = Post::factory()->draft()->create();
        $this->get(route('news.show', $scheduled))->assertNotFound();
        $this->get(route('news.show', $draft))->assertNotFound();
        $this->get('/actualites')->assertDontSee($scheduled->title)->assertDontSee($draft->title);
    }

    public function test_news_listing_is_paginated_and_filterable(): void
    {
        Post::factory()->count(12)->create();
        $this->get('/actualites')->assertOk()->assertSee('aria-label="Pagination"', false);
        $this->get('/actualites?page=2')->assertOk();
        $this->get('/actualites?categorie=informations-pratiques')->assertSee('Prendre rendez-vous')->assertSee('un service gratuit')->assertDontSee('lance son nouveau site');
    }

    public function test_article_has_share_links_and_open_graph(): void
    {
        $post = Post::query()->where('slug', 'prendre-rendez-vous-gratuitement')->first();
        $this->get(route('news.show', $post))
            ->assertSee('property="og:title"', false)
            ->assertSee('"@type":"NewsArticle"', false)
            ->assertSee('wa.me/?text=', false)
            ->assertSee('Copier le lien');
    }

    public function test_event_is_listed_with_its_date(): void
    {
        $event = Post::factory()->event()->create(['title' => 'Journée de dépistage']);
        $this->get('/evenements')->assertSee('Journée de dépistage');
        $this->get(route('events.show', $event))->assertOk()->assertSee('"@type":"Event"', false);
        $this->get(route('news.show', $event))->assertNotFound();
    }

    public function test_home_carousel_is_accessible_and_administrable(): void
    {
        Slide::factory()->create(['title' => 'Campagne spéciale']);
        Slide::factory()->create(['title' => 'Bientôt', 'starts_at' => now()->addWeek()]);

        $this->get('/')
            ->assertSee('data-carousel', false)
            ->assertSee('aria-roledescription="carrousel"', false)
            ->assertSee('data-carousel-toggle', false)
            ->assertSee('data-carousel-prev', false)
            ->assertSee('Campagne spéciale')
            ->assertDontSee('Bientôt');
    }

    public function test_youtube_videos_use_lazy_privacy_friendly_player(): void
    {
        $video = Video::factory()->create(['title' => 'Visite du centre']);
        Video::factory()->create(['title' => 'Sans identifiant', 'youtube_id' => null]);

        $this->get('/videos')->assertSee('Visite du centre')->assertDontSee('Sans identifiant')
            ->assertSee('data-yt="aqz-KE-bpKQ"', false)
            ->assertDontSee('<iframe src="https://www.youtube', false); // pas d'iframe avant le clic
        $this->get(route('videos.show', $video))->assertOk()->assertSee('"@type":"VideoObject"', false);
        $this->get('/')->assertSee('En vidéo');
    }

    public function test_gallery_has_lightbox_links_and_alt_texts(): void
    {
        $album = Album::query()->where('slug', 'ophtalmologie')->first();
        $this->get(route('gallery.show', $album))->assertSee('data-lightbox="album-'.$album->id.'"', false)->assertSee('alt="Illustration', false);
    }

    public function test_sitemap_lists_published_content_only(): void
    {
        $draft = Page::factory()->draft()->create();
        $xml = $this->get('/sitemap.xml')->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertStringContainsString(route('services.show', Service::query()->first()), $xml);
        $this->assertStringContainsString(route('sites.show', Site::query()->first()), $xml);
        $this->assertStringNotContainsString($draft->slug, $xml);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertSee('Disallow: /');
    }

    public function test_unknown_page_returns_french_404(): void
    {
        $this->get('/nexiste-pas')->assertNotFound()->assertSee('Page introuvable');
    }
}
