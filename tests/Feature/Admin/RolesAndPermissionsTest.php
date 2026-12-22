<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Enums\Role;
use App\Models\Page;
use App\Models\Post;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_contributor_can_only_save_drafts(): void
    {
        $contributor = $this->user(Role::Contributor);
        $this->actingAs($contributor)->post(route('admin.posts.store'), [
            'type' => 'news', 'title' => 'Proposition', 'status' => 'published',
        ])->assertRedirect();

        $post = Post::query()->where('title', 'Proposition')->firstOrFail();
        $this->assertSame(ContentStatus::Draft, $post->status);
        $this->assertSame($contributor->id, $post->author_id);
    }

    public function test_contributor_cannot_edit_published_or_foreign_content_nor_delete(): void
    {
        $contributor = $this->user(Role::Contributor);
        $published = Post::factory()->create(['author_id' => $contributor->id]);
        $foreign = Post::factory()->draft()->create(['author_id' => $this->user()->id]);
        $own = Post::factory()->draft()->create(['author_id' => $contributor->id]);

        $this->actingAs($contributor);
        $this->get(route('admin.posts.edit', $published))->assertForbidden();
        $this->get(route('admin.posts.edit', $foreign))->assertForbidden();
        $this->get(route('admin.posts.edit', $own))->assertOk();
        $this->delete(route('admin.posts.destroy', $own))->assertForbidden();
        $this->patch(route('admin.publication.toggle', ['posts', $own->id]))->assertForbidden();
    }

    public function test_editor_can_publish_and_delete(): void
    {
        $editor = $this->user(Role::Editor);
        $post = Post::factory()->draft()->create();

        $this->actingAs($editor)->patch(route('admin.publication.toggle', ['posts', $post->id]))->assertRedirect();
        $this->assertTrue($post->fresh()->isPublished());
        $this->delete(route('admin.posts.destroy', $post))->assertRedirect();
        $this->assertModelMissing($post);
    }

    public function test_administration_areas_are_restricted(): void
    {
        $editor = $this->user(Role::Editor);
        $this->actingAs($editor);
        foreach (['admin.users.index', 'admin.audit.index', 'admin.sites.create', 'admin.site.identity.edit', 'admin.cms.system', 'admin.cms.storage.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        foreach (['general', 'seo', 'security'] as $section) {
            $this->get(route('admin.site.settings', $section))->assertForbidden();
            $this->get(route('admin.cms.settings', 'general'))->assertForbidden();
        }
        $this->put(route('admin.sites.update', Site::factory()->create()), ['name' => 'x'])->assertForbidden();

        $contributor = $this->user(Role::Contributor);
        $this->actingAs($contributor)->get(route('admin.messages.index'))->assertForbidden();
        $this->actingAs($contributor)->get(route('admin.slides.create'))->assertForbidden();
    }

    public function test_admin_manages_users_but_not_higher_roles(): void
    {
        $admin = $this->user(Role::Admin);
        $super = $this->user(Role::SuperAdmin);
        $this->actingAs($admin);

        $this->get(route('admin.users.index'))->assertOk();
        $this->post(route('admin.users.store'), ['name' => 'Éditrice', 'email' => 'editrice@example.com', 'role' => 'editor', 'is_active' => '1', 'password' => 'Robuste#Pass2026', 'password_confirmation' => 'Robuste#Pass2026'])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'editrice@example.com', 'role' => 'editor']);

        $this->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@example.com', 'role' => 'super_admin', 'password' => 'Robuste#Pass2026', 'password_confirmation' => 'Robuste#Pass2026'])->assertForbidden();
        $this->get(route('admin.users.edit', $super))->assertForbidden();
        $this->delete(route('admin.users.destroy', $super))->assertForbidden();
    }

    public function test_nobody_can_delete_their_own_account_or_the_last_super_admin(): void
    {
        $super = $this->user(Role::SuperAdmin);
        $this->actingAs($super)->delete(route('admin.users.destroy', $super))->assertForbidden();
        $this->put(route('admin.users.update', $super), ['name' => $super->name, 'email' => $super->email, 'role' => 'admin', 'is_active' => '1'])->assertStatus(422);
        $this->assertSame(Role::SuperAdmin, $super->fresh()->role);
    }

    public function test_password_rules_are_enforced_for_new_accounts(): void
    {
        $this->actingAs($this->user(Role::Admin))
            ->post(route('admin.users.store'), ['name' => 'X', 'email' => 'y@example.com', 'role' => 'editor', 'password' => 'motdepasse', 'password_confirmation' => 'motdepasse'])
            ->assertSessionHasErrors('password');
    }

    public function test_super_admin_has_full_access(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        foreach (['admin.users.index', 'admin.audit.index', 'admin.sites.create', 'admin.messages.index', 'admin.slides.create',
            'admin.site.identity.edit', 'admin.site.navigation.edit', 'admin.cms.system', 'admin.cms.extensions', 'admin.cms.storage.index', 'admin.cms.media.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        foreach (\App\Support\SettingsSections::all() as $space => $sections) {
            foreach (array_keys($sections) as $section) {
                $this->get(route("admin.{$space}.settings", $section))->assertOk();
            }
        }
    }

    public function test_actions_are_traced_in_audit_log(): void
    {
        $editor = $this->user();
        $page = Page::factory()->create();
        $this->actingAs($editor)->put(route('admin.pages.update', $page), ['title' => 'Nouveau titre', 'section' => 'institution', 'status' => 'published']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'content.updated', 'user_id' => $editor->id, 'subject_id' => $page->id]);
    }
}
