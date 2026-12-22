<?php

namespace Tests\Feature\Public;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_csp_are_sent(): void
    {
        $response = $this->get('/contact');
        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]+'/", $csp);
        $this->assertStringContainsString('https://www.youtube-nocookie.com', $csp);
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_inline_script_tags_carry_the_csp_nonce(): void
    {
        $response = $this->get('/');
        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $m);
        $response->assertSee('nonce="'.$m[1].'"', false);
    }

    public function test_user_content_cannot_inject_scripts(): void
    {
        $post = Post::factory()->create([
            'title' => '<img src=x onerror=alert(1)>',
            'body' => "Texte <script>alert('xss')</script>\n\n[lien](javascript:alert(1))",
        ]);
        $this->get(route('news.show', $post))
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertDontSee('<img src=x onerror', false)
            ->assertDontSee('href="javascript:', false);
    }

    public function test_admin_pages_are_not_cached_or_indexed(): void
    {
        $this->actingAs($this->user())->get('/admin')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }
}
