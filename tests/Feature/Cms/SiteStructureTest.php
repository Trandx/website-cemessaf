<?php

namespace Tests\Feature\Cms;

use App\Enums\Role;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\MenuService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Organisation Site web / CMS : menus, modules, maintenance, système,
 * pages de paramètres déclaratives, CSP et réponses des formulaires dynamiques.
 */
class SiteStructureTest extends TestCase
{
    use RefreshDatabase;

    private function rows(string $location): array
    {
        return MenuItem::query()->where('location', $location)->orderBy('id')->get()->mapWithKeys(fn ($i) => [$i->id => [
            'id' => $i->id, 'parent_id' => $i->parent_id, 'sort_order' => $i->sort_order, 'label' => $i->label, 'type' => $i->type,
            'route' => $i->route, 'page_id' => $i->page_id, 'url' => $i->url, 'icon' => $i->icon, 'is_visible' => $i->is_visible ? '1' : null,
        ]])->all();
    }

    public function test_default_menus_reproduce_the_original_navigation(): void
    {
        $page = Page::factory()->create(['title' => 'Notre équipe médicale', 'slug' => 'equipe']);
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['Le CEMESSAF', 'Services', 'Nos centres', 'Actualités', 'Médiathèque', 'Contact', 'Notre équipe médicale'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertStringContainsString(route('institution.show', $page), $html, 'pages institutionnelles listées automatiquement');
        $this->get(route('services.index'))->assertSee('aria-current="page"', false);
    }

    public function test_menu_editor_reorders_hides_nests_and_adds_links(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $rows = $this->rows('footer');
        $ids = array_keys($rows);
        $contact = MenuItem::query()->where('location', 'footer')->where('route', 'contact')->value('id');
        $videos = MenuItem::query()->where('location', 'footer')->where('route', 'videos.index')->value('id');
        foreach ($rows as $id => $row) {
            $rows[$id]['sort_order'] = $row['sort_order'] + 1;
        }
        $rows[$contact]['sort_order'] = 0;               // Contact en premier
        $rows[$videos]['is_visible'] = null;             // Vidéos masqué
        $rows[$ids[0]]['type'] = 'url';
        $rows[$ids[0]]['url'] = 'https://www.who.int/fr';
        $rows[$ids[0]]['new_tab'] = '1';

        $this->put(route('admin.site.navigation.update'), ['location' => 'footer', 'items' => $rows])->assertSessionHasNoErrors();
        $footer = app(MenuService::class)->tree('footer');
        $this->assertSame('Contact', $footer[0]['label']);
        $this->assertNotContains('Vidéos', array_column($footer, 'label'));
        $this->assertContains('https://www.who.int/fr', array_column($footer, 'url'));
        $this->get('/')->assertSee('href="https://www.who.int/fr" class="text-on-inverse-muted no-underline hover:text-white hover:underline"  target="_blank" rel="noopener"', false);

        $this->post(route('admin.site.navigation.store'), ['location' => 'footer'])->assertRedirect();
        $this->assertSame(count($ids) + 1, MenuItem::query()->where('location', 'footer')->count());

        $this->post(route('admin.site.navigation.reset'), ['location' => 'footer'])->assertRedirect();
        $this->assertSame('Le CEMESSAF', app(MenuService::class)->tree('footer')[0]['label']);
    }

    public function test_menu_validation_rejects_unsafe_links_and_deep_nesting(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $rows = $this->rows('header');
        $first = array_key_first($rows);
        $child = MenuItem::query()->where('location', 'header')->whereNotNull('parent_id')->value('id');

        $bad = $rows;
        $bad[$first]['type'] = 'url';
        $bad[$first]['url'] = 'javascript:alert(1)';
        $this->put(route('admin.site.navigation.update'), ['location' => 'header', 'items' => $bad])->assertSessionHasErrors("items.$first.url");

        $deep = $rows;
        $deep[$first]['parent_id'] = $child;
        $this->put(route('admin.site.navigation.update'), ['location' => 'header', 'items' => $deep])->assertSessionHasErrors("items.$first.parent_id");

        $this->actingAs($this->user(Role::Contributor))->get(route('admin.site.navigation.edit'))->assertForbidden();
    }

    public function test_unpublished_pages_disappear_from_menus(): void
    {
        $page = Page::factory()->draft()->create(['title' => 'Page en préparation']);
        MenuItem::query()->create(['location' => 'footer', 'label' => 'En préparation', 'type' => 'page', 'page_id' => $page->id, 'sort_order' => 99]);
        app(MenuService::class)->flush();
        $this->get('/')->assertDontSee('En préparation');
    }

    public function test_disabling_appointments_removes_public_pages_and_buttons(): void
    {
        $this->get(route('appointments.create'))->assertOk();
        $this->actingAs($this->user(Role::SuperAdmin))
            ->put(route('admin.cms.extensions.update'), ['modules' => ['social', 'contact_widget', 'public_splash']])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/rendez-vous')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('/rendez-vous"', false)->assertSee('id="site-splash"', false);

        $this->actingAs($this->user(Role::SuperAdmin))->put(route('admin.cms.extensions.update'), ['modules' => ['appointments']]);
        auth()->logout();
        $this->get('/')->assertSee('/rendez-vous"', false)->assertDontSee('id="site-splash"', false);
    }

    public function test_public_maintenance_keeps_the_admin_available(): void
    {
        $admin = $this->user(Role::SuperAdmin);
        $this->actingAs($admin)->post(route('admin.cms.system.maintenance'), ['enabled' => 1])->assertRedirect();
        $this->get('/')->assertOk(); // connecté : le site reste visible pour vérification
        auth()->logout();

        $this->get('/')->assertStatus(503)->assertSee('Maintenance en cours');
        $this->get(route('admin.login'))->assertOk();

        $this->actingAs($admin)->post(route('admin.cms.system.maintenance'), ['enabled' => 0]);
        auth()->logout();
        $this->get('/')->assertOk();
    }

    public function test_system_page_and_cache_clear(): void
    {
        $this->actingAs($this->user(Role::Editor))->get(route('admin.cms.system'))->assertForbidden();
        $this->actingAs($this->user(Role::SuperAdmin))->get(route('admin.cms.system'))->assertOk()->assertSee('PHP')->assertSee(PHP_VERSION);
        $this->post(route('admin.cms.system.cache'))->assertRedirect()->assertSessionHas('success');
    }

    public function test_runtime_settings_are_applied(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->put(route('admin.site.settings.update', 'seo'), [
            'default_seo_description' => 'Description', 'seo_title_separator' => '—', 'seo_indexing' => '0', 'google_site_verification' => 'abc_123',
        ])->assertSessionHasNoErrors();
        $this->put(route('admin.cms.settings.update', 'general'), ['admin_per_page' => 10, 'admin_splash' => '0'])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get(route('contact'))->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('google-site-verification', false)->assertSee('Contact et rendez-vous — CEMESSAF', false);
        $this->get('/robots.txt')->assertSee('Disallow: /');
        $this->assertSame(10, Settings::perPage());
    }

    public function test_csp_origins_from_settings_are_validated(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $base = ['contact_rate_per_minute' => 3, 'appointments_rate_per_minute' => 5];
        $this->put(route('admin.site.settings.update', 'security'), $base + ['csp_extra_img' => "https://CDN.exemple.cm/\nhttps://*.exemple.org"])->assertSessionHasNoErrors();
        $this->assertSame("https://cdn.exemple.cm\nhttps://*.exemple.org", Settings::get('csp_extra_img'));
        $this->put(route('admin.site.settings.update', 'security'), $base + ['csp_extra_img' => 'https://cdn.exemple.cm/chemin'])->assertSessionHasErrors('csp_extra_img');
        $this->put(route('admin.site.settings.update', 'security'), $base + ['csp_extra_img' => "http://cdn.exemple.cm"])->assertSessionHasErrors('csp_extra_img');
        $this->put(route('admin.site.settings.update', 'security'), $base + ['csp_extra_frame' => "https://*; script-src *"])->assertSessionHasErrors('csp_extra_frame');
    }

    public function test_csp_matches_the_specification(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("#frame-src [^;]*https://www\.youtube-nocookie\.com[^;]*https://www\.openstreetmap\.org#", $csp);
        $this->assertMatchesRegularExpression("#img-src 'self' data: blob: https://i\.ytimg\.com#", $csp);
        $this->assertStringContainsString(rtrim(config('app.url'), '/'), $csp);
        $this->assertStringNotContainsString("'unsafe-inline'", $csp);
    }

    public function test_background_form_submissions_receive_json(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $headers = ['X-Webx-Ajax' => '1', 'Accept' => 'application/json'];

        // Succès : redirection et message transformés en JSON, message non répété à la page suivante.
        $this->put(route('admin.site.settings.update', 'media'), ['media_webp_quality' => 82, 'media_image_max_kb' => 4096], $headers)
            ->assertOk()->assertJsonPath('level', 'success')->assertJsonPath('redirect', route('admin.site.settings', 'media'))
            ->assertJson(fn ($j) => $j->where('message', fn ($m) => str_contains($m, 'enregistrés'))->etc());
        $this->get(route('admin.site.settings', 'media'))->assertDontSee('alert-success', false);

        // Erreurs de validation : 422 avec les champs concernés.
        $this->put(route('admin.site.settings.update', 'media'), ['media_webp_quality' => 10, 'media_image_max_kb' => 4096], $headers)
            ->assertStatus(422)->assertJsonValidationErrors('media_webp_quality');

        // Erreur ajoutée par le contrôleur (withErrors) : 422 également.
        $this->put(route('admin.cms.storage.defaults'), ['media_disk' => 'public', 'documents_disk' => 'public'], $headers)
            ->assertStatus(422)->assertJsonValidationErrors('documents_disk');

        // Sans l'en-tête : comportement classique.
        $this->put(route('admin.site.settings.update', 'media'), ['media_webp_quality' => 82, 'media_image_max_kb' => 4096])->assertRedirect();
    }

    public function test_sidebar_groups_settings_in_two_spaces_without_duplicates(): void
    {
        $html = $this->actingAs($this->user(Role::SuperAdmin))->get(route('admin.dashboard'))->getContent();
        $this->assertStringContainsString('Site web', $html);
        $this->assertStringContainsString('id="wx-media-config"', $html);
        $urls = [];
        foreach (['site', 'cms'] as $space) {
            foreach (\App\Support\AdminNavigation::visible($space) as $entry) {
                $urls[] = $entry['url'];
            }
        }
        $this->assertSame(count($urls), count(array_unique($urls)), 'chaque réglage a un seul emplacement principal');
    }

    public function test_sidebar_follows_the_reference_layout(): void
    {
        $html = $this->actingAs($this->user(Role::SuperAdmin))->get(route('admin.dashboard'))->getContent();
        // Tableau de bord actif, espaces repliés, compteurs = nombre de liens.
        $this->assertMatchesRegularExpression('#data-tone="dashboard"\s+aria-current="page"#', $html);
        $this->assertDoesNotMatchRegularExpression('#<details class="wx-nav-block"[^>]*open#', $html);
        $this->assertMatchesRegularExpression('#data-tone="site"[^>]*>\s*<summary[^>]*>.*?Site web.*?>24</span>#s', $html);
        $this->assertMatchesRegularExpression('#data-tone="cms"[^>]*>\s*<summary[^>]*>.*?CMS.*?>9</span>#s', $html);
        foreach (['Contenus', 'Médias', 'Communication', 'Réglages du site'] as $group) {
            $this->assertStringContainsString('<p class="wx-nav-group-label"', $html);
            $this->assertStringContainsString('>'.$group.'</p>', $html);
        }

        // Page d'un espace : son bloc est ouvert et l'élément actif est marqué.
        $html = $this->get(route('admin.cms.media.index'))->getContent();
        $this->assertMatchesRegularExpression('#<details class="wx-nav-block" name="wx-nav-space" data-tone="cms"\s+open#', $html);
        $this->assertMatchesRegularExpression('#<a [^>]*class="wx-nav-item"[^>]*aria-current="page"[^>]*>(?:(?!</a>).)*Médiathèque#s', $html);

        // Un contributeur ne voit que ses liens : le compteur suit.
        $html = $this->actingAs($this->user(Role::Contributor))->get(route('admin.dashboard'))->getContent();
        $this->assertMatchesRegularExpression('#data-tone="cms"[^>]*>\s*<summary[^>]*>.*?CMS.*?>2</span>#s', $html, 'vue d’ensemble + médiathèque');
        $this->assertStringNotContainsString(route('admin.cms.storage.index'), $html);
    }
}
