<?php

namespace Tests\Feature\Public;

use App\Models\ContactMessage;
use App\Models\Site;
use App\Notifications\NewContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'site_id' => Site::factory()->create(['emails' => ['centre@example.com']])->id,
            'name' => 'Awa Ngono',
            'email' => 'awa@example.com',
            'phone' => '+237 677 00 00 00',
            'subject' => 'Demande de rendez-vous',
            'message' => 'Bonjour, je souhaite un rendez-vous en ophtalmologie.',
            'consent' => '1',
            'website' => '',
            'started_at' => encrypt(time() - 30),
        ], $overrides);
    }

    public function test_valid_message_is_stored_and_sent_to_the_site(): void
    {
        Notification::fake();
        $this->post('/contact', $this->payload())->assertRedirect('/contact')->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', ['email' => 'awa@example.com', 'subject' => 'Demande de rendez-vous']);
        Notification::assertSentOnDemand(NewContactMessage::class);
    }

    public function test_server_side_validation(): void
    {
        $this->post('/contact', $this->payload(['email' => 'pas-un-email', 'message' => 'court', 'consent' => null, 'site_id' => 999]))
            ->assertSessionHasErrors(['email', 'message', 'consent', 'site_id']);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_csrf_protection_is_active(): void
    {
        // Le middleware CSRF est désactivé automatiquement dans les tests : on vérifie qu'il est bien enregistré.
        $this->assertContains(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, app(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['web']);
    }

    public function test_honeypot_and_too_fast_submissions_are_silently_dropped(): void
    {
        $this->post('/contact', $this->payload(['website' => 'http://spam.test']))->assertSessionHas('success');
        $this->post('/contact', $this->payload(['started_at' => encrypt(time())]))->assertSessionHas('success');
        $this->post('/contact', $this->payload(['started_at' => 'falsifié']))->assertSessionHas('success');
        $this->assertDatabaseCount('contact_messages', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.contact.spam']);
    }

    public function test_rate_limiting(): void
    {
        $data = $this->payload();
        for ($i = 0; $i < 3; $i++) {
            $this->post('/contact', $data)->assertSessionHas('success');
        }
        $this->post('/contact', $data)->assertSessionHasErrors('throttle');
        $this->assertSame(3, ContactMessage::query()->count());
    }

    public function test_html_in_message_is_escaped_in_admin(): void
    {
        $this->post('/contact', $this->payload(['message' => '<script>alert("x")</script> Bonjour, ceci est un test.']));
        $message = ContactMessage::query()->first();
        $this->actingAs($this->user())->get(route('admin.messages.show', $message))
            ->assertDontSee('<script>alert("x")</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
