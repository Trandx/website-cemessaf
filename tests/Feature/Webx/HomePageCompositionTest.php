<?php

namespace Tests\Feature\Webx;

use App\Enums\Role;
use App\Models\HomeSection;
use App\Models\Post;
use App\Models\Site;
use App\Support\HomeLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Composition de la page d'accueil depuis le CMS : choix, ordre, réglages, blocs libres. */
class HomePageCompositionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        $rows = [];
        foreach (HomeSection::query()->ordered()->get() as $i => $s) {
            $rows[$s->id] = array_merge(['id' => $s->id, 'sort_order' => $i + 1, 'is_visible' => $s->is_visible ? '1' : null, 'title' => $s->title, 'lead' => $s->lead, 'body' => $s->body], $overrides[$s->type] ?? []);
        }

        return ['sections' => $rows];
    }

    private function section(string $type): HomeSection
    {
        return HomeSection::query()->where('type', $type)->firstOrFail();
    }

    public function test_default_composition_matches_the_original_home_page(): void
    {
        $this->assertSame(array_column(HomeLayout::defaultRows(), 'type'), HomeSection::query()->ordered()->pluck('type')->all());
        Site::factory()->create(['is_active' => true]);
        Post::factory()->count(2)->create();

        $this->get('/')->assertOk()
            ->assertSee('<h1 id="accueil-hero"', false)
            ->assertSeeInOrder(['id="accueil-hero"', 'id="accueil-specialties"', 'id="accueil-sites"', 'id="accueil-news"', 'id="accueil-appointment"'], false);
    }

    public function test_editor_reorders_hides_and_renames_sections(): void
    {
        foreach (range(1, 5) as $i) {
            Post::factory()->create(['title' => "Actualité numéro $i", 'published_at' => now()->subDays(10 - $i)]);
        }
        $payload = $this->payload([
            'news' => ['sort_order' => 1, 'title' => 'Les nouvelles du centre', 'limit' => 3],
            'hero' => ['sort_order' => 2, 'is_visible' => null],
            'specialties' => ['sort_order' => 3],
        ]);

        $this->actingAs($this->user(Role::Editor))->put(route('admin.home.update'), $payload)
            ->assertRedirect(route('admin.home.edit'))->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()
            ->assertDontSee('id="accueil-hero"', false)
            ->assertSee('<h1 class="sr-only">', false)          // titre principal conservé sans bandeau
            ->assertSee('Les nouvelles du centre')
            ->assertSeeInOrder(['id="accueil-news"', 'id="accueil-specialties"'], false)
            ->getContent();
        foreach ([5, 4, 3] as $i) {
            $this->assertStringContainsString("Actualité numéro $i", $html);
        }
        $this->assertStringNotContainsString('Actualité numéro 2', $html, 'limite de 3 actualités respectée');
        $this->assertSame(3, $this->section('news')->limit());
        $this->assertDatabaseHas('audit_logs', ['action' => 'home.updated']);
    }

    public function test_sections_without_published_content_are_omitted(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="accueil-events"', false)->assertDontSee('id="accueil-news"', false);
        Post::factory()->event()->create(['title' => 'Journée de prévention']);
        $this->get('/')->assertSee('id="accueil-events"', false)->assertSee('Journée de prévention');
    }

    public function test_text_blocks_can_be_added_edited_placed_and_deleted(): void
    {
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor)->post(route('admin.home.store'), ['type' => 'text'])->assertRedirect();
        $block = $this->section('text');
        $this->assertFalse($block->is_visible, 'un nouveau bloc est masqué jusqu’à sa rédaction');

        $payload = $this->payload(['text' => ['sort_order' => 0, 'is_visible' => '1', 'title' => 'Campagne de dépistage', 'body' => "Consultations **gratuites**.\n\n<script>alert(1)</script>", 'button_label' => 'Prendre rendez-vous', 'button_url' => '/rendez-vous', 'style' => 'primary']]);
        $this->actingAs($editor)->put(route('admin.home.update'), $payload)->assertSessionHasNoErrors();

        $this->get('/')->assertOk()
            ->assertSee('<strong>gratuites</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('href="/rendez-vous"', false)
            ->assertSee('bg-primary-soft', false)
            ->assertSeeInOrder(['Campagne de dépistage', 'id="accueil-hero"'], false);

        $this->actingAs($editor)->delete(route('admin.home.destroy', $block))->assertRedirect();
        $this->assertDatabaseMissing('home_sections', ['id' => $block->id]);
    }

    public function test_validation_rejects_unsafe_links_out_of_range_limits_and_empty_blocks(): void
    {
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor)->post(route('admin.home.store'), ['type' => 'text']);
        $block = $this->section('text');
        $news = $this->section('news');

        $payload = $this->payload([
            'text' => ['is_visible' => '1', 'title' => '', 'body' => '', 'button_label' => 'Cliquer', 'button_url' => 'javascript:alert(1)'],
            'news' => ['limit' => 50],
        ]);
        $this->actingAs($editor)->put(route('admin.home.update'), $payload)
            ->assertSessionHasErrors(["sections.{$block->id}.button_url", "sections.{$block->id}.body", "sections.{$news->id}.limit"]);

        $payload['sections'][$block->id]['button_url'] = '//evil.test';
        $this->actingAs($editor)->put(route('admin.home.update'), $payload)->assertSessionHasErrors("sections.{$block->id}.button_url");
        $this->assertNull($news->fresh()->settings['limit'] ?? null);
    }

    public function test_catalog_sections_cannot_be_deleted_only_hidden(): void
    {
        $this->actingAs($this->user(Role::Editor))->delete(route('admin.home.destroy', $this->section('news')))->assertForbidden();
        $this->actingAs($this->user(Role::Editor))->post(route('admin.home.store'), ['type' => 'news'])->assertSessionHasErrors('type');
        $this->assertSame(1, HomeSection::query()->where('type', 'news')->count());
    }

    public function test_reset_restores_the_default_composition_and_keeps_text_blocks_hidden(): void
    {
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor)->post(route('admin.home.store'), ['type' => 'text']);
        $this->actingAs($editor)->put(route('admin.home.update'), $this->payload(['hero' => ['is_visible' => null, 'sort_order' => 30, 'title' => 'Autre titre'], 'text' => ['is_visible' => '1', 'body' => 'Bloc']]));

        $this->actingAs($editor)->post(route('admin.home.reset'))->assertRedirect();

        $this->assertSame(array_column(HomeLayout::defaultRows(), 'type'), HomeSection::query()->where('type', '!=', 'text')->ordered()->pluck('type')->all());
        $this->assertTrue($this->section('hero')->is_visible);
        $this->assertNull($this->section('hero')->title);
        $this->assertFalse($this->section('text')->is_visible);
        $this->assertSame('Bloc', $this->section('text')->body);
    }

    public function test_only_authorized_users_compose_the_home_page(): void
    {
        $contributor = $this->user(Role::Contributor);
        $this->actingAs($contributor)->get(route('admin.home.edit'))->assertForbidden();
        $this->actingAs($contributor)->put(route('admin.home.update'), $this->payload())->assertForbidden();

        $this->actingAs($this->user(Role::Editor))->get(route('admin.home.edit'))->assertOk()
            ->assertSee('data-sortable', false)->assertSee('Bandeau d’accueil')->assertSee('Aucun contenu publié');
    }

    public function test_catalog_types_added_later_appear_hidden_at_the_end(): void
    {
        $this->section('gallery')->delete();
        $this->actingAs($this->user(Role::Editor))->get(route('admin.home.edit'))->assertOk();
        $gallery = $this->section('gallery');
        $this->assertFalse($gallery->is_visible);
        $this->assertSame((int) HomeSection::query()->max('sort_order'), $gallery->sort_order);
    }
}
