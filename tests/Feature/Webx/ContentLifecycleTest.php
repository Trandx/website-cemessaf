<?php

namespace Tests\Feature\Webx;

use App\Enums\ContentStatus;
use App\Enums\Role;
use App\Models\Page;
use App\Models\Post;
use App\Notifications\EventPublished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** WX-01 bis : statuts Brouillon / Programmé / Publié / Archivé, médias et auteur. */
class ContentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_future_publication_date_schedules_then_publishes_automatically(): void
    {
        $post = Post::factory()->create(['status' => ContentStatus::Published, 'published_at' => now()->addHour()]);
        $this->assertSame(ContentStatus::Scheduled, $post->fresh()->status);
        $this->get($post->publicUrl())->assertNotFound();

        $this->travel(2)->hours();
        $this->artisan('content:publish-scheduled')->assertSuccessful();

        $this->assertSame(ContentStatus::Published, $post->fresh()->status);
        $this->get($post->fresh()->publicUrl())->assertOk();
    }

    public function test_archived_content_leaves_the_site_and_can_be_restored(): void
    {
        $editor = $this->user(Role::Editor);
        $post = Post::factory()->create();

        $this->actingAs($editor)->patch(route('admin.publication.toggle', ['posts', $post->id]), ['action' => 'archive'])->assertRedirect();
        $this->assertSame(ContentStatus::Archived, $post->fresh()->status);
        $this->get($post->publicUrl())->assertNotFound();
        $this->actingAs($editor)->get(route('admin.posts.index', ['statut' => 'archived']))->assertOk()->assertSee($post->title);

        $this->actingAs($editor)->patch(route('admin.publication.toggle', ['posts', $post->id]), ['action' => 'restore']);
        $this->assertSame(ContentStatus::Draft, $post->fresh()->status);
    }

    public function test_contributor_cannot_publish_or_archive(): void
    {
        $post = Post::factory()->create();
        $this->actingAs($this->user(Role::Contributor))->patch(route('admin.publication.toggle', ['posts', $post->id]), ['action' => 'archive'])->assertForbidden();
    }

    public function test_event_publication_notifies_the_team(): void
    {
        Notification::fake();
        $admin = $this->user(Role::Admin);
        Post::factory()->event()->create();
        Notification::assertSentTo($admin, EventPublished::class);
    }

    public function test_event_page_shows_participation_gallery_videos_and_author(): void
    {
        Storage::fake('public');
        $editor = $this->user(Role::Editor, ['name' => 'Marie Essomba']);
        $this->actingAs($editor)->post(route('admin.posts.store'), [
            'type' => 'event', 'title' => 'Journée portes ouvertes', 'excerpt' => 'Visite des centres.', 'body' => 'Programme.',
            'event_starts_at' => now()->addWeek()->format('Y-m-d\TH:i'), 'event_location' => 'Yaoundé',
            'event_participation' => 'Entrée **libre**, sans inscription.', 'event_registration_url' => 'https://example.com/inscription',
            'status' => 'published', 'gallery' => [$this->jpeg('a.jpg'), $this->jpeg('b.jpg')],
            'video_urls' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertSessionHasNoErrors();

        $post = Post::query()->where('title', 'Journée portes ouvertes')->firstOrFail();
        $this->assertSame(2, $post->gallery()->count());
        $this->assertSame(1, $post->videos()->count());

        $this->get($post->publicUrl())->assertOk()
            ->assertSee('Modalités de participation')->assertSee('<strong>libre</strong>', false)
            ->assertSee('https://example.com/inscription', false)
            ->assertSee('data-lightbox="content-'.$post->id.'"', false)
            ->assertSee('data-yt="dQw4w9WgXcQ"', false)
            ->assertSee('Marie Essomba');
    }

    public function test_page_specific_contact_profiles_replace_the_defaults(): void
    {
        $profile = \App\Models\ContactProfile::query()->create(['name' => 'Service ophtalmologie', 'country_code' => '+237', 'phone' => '699 55 44 33', 'is_active' => true, 'show_in_widget' => false]);
        $profile->channels()->create(['type' => 'phone', 'is_active' => true]);
        $editor = $this->user(Role::Editor);

        $this->actingAs($editor)->post(route('admin.pages.store'), ['title' => 'Notre équipe', 'section' => 'institution', 'body' => 'Texte.', 'status' => 'published', 'contact_profiles' => [$profile->id]])
            ->assertSessionHasNoErrors();
        $page = Page::query()->where('title', 'Notre équipe')->firstOrFail();
        $this->assertSame([$profile->id], $page->contactProfiles()->pluck('contact_profiles.id')->all());

        $this->get(route('institution.show', $page))->assertOk()->assertSee('Service ophtalmologie')->assertSee('tel:+237699554433', false);
    }
}
