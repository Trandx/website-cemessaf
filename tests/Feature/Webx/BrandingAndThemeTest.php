<?php

namespace Tests\Feature\Webx;

use App\Enums\Role;
use App\Models\Theme;
use App\Services\ThemeService;
use App\Support\SvgSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** WX-01, WX-02, WX-10 à WX-12 : identité Web-X, splash, personnalisation sans redéploiement. */
class BrandingAndThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_back_office_uses_web_x_identity_and_its_own_splash(): void
    {
        $this->actingAs($this->user(Role::Admin))->get(route('admin.dashboard'))->assertOk()
            ->assertSee('<body class="wx', false)
            ->assertSee('brand/webx-favicon.svg', false)
            ->assertSee('brand/webx-logo-dark.svg', false)
            ->assertSee('id="wx-splash"', false)
            ->assertSee('class="wx-w1"', false)
            ->assertSee('| Web-X</title>', false);
        auth()->logout();
        $this->get(route('admin.login'))->assertOk()->assertSee('id="wx-splash"', false)->assertDontSee('logo-cemessaf.svg');
    }

    public function test_public_site_uses_the_client_identity_and_logo_splash(): void
    {
        $html = $this->get('/')->assertOk()->assertSee('id="site-splash"', false)->assertDontSee('id="wx-splash"', false)->getContent();
        $this->assertStringNotContainsString('webx-logo', $html);
        $this->assertStringContainsString('id="theme-vars"', $html);
    }

    public function test_brand_assets_exist_in_every_variant(): void
    {
        foreach (['webx-logo.svg', 'webx-logo-dark.svg', 'webx-mark.svg', 'webx-mark-dark.svg', 'webx-favicon.svg'] as $file) {
            $this->assertFileExists(public_path('brand/'.$file));
            $this->assertStringContainsString('<svg', file_get_contents(public_path('brand/'.$file)));
        }
    }

    public function test_splash_animations_respect_reduced_motion_and_always_exit(): void
    {
        $css = file_get_contents(resource_path('css/webx.css')).file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertMatchesRegularExpression('/wx-splash-out [^;]*3\.5s/', $css, 'sortie automatique du splash d’administration');
        $this->assertStringContainsString('.splash-seen', $css);
    }

    public function test_svg_logos_are_sanitized(): void
    {
        $dirty = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10" onload="alert(1)"><script>alert(2)</script>'
            .'<a href="javascript:alert(3)"><path d="M0 0h10v10z" fill="#123456"/></a><foreignObject><div>x</div></foreignObject>'
            .'<use href="https://evil.test/x.svg#a"/></svg>';
        $clean = SvgSanitizer::sanitize($dirty);

        foreach (['onload', '<script', 'javascript:', 'foreignObject', 'evil.test'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $clean);
        }
        $this->assertStringContainsString('<path', $clean);
        $this->assertStringContainsString('pathLength="1"', SvgSanitizer::sanitize($dirty, true));
    }

    public function test_draft_preview_publish_and_restore_cycle(): void
    {
        $admin = $this->user(Role::Admin);
        $tokens = array_merge(ThemeService::DEFAULTS, ['color_primary' => '#5b3df5', 'font_heading' => 'manrope', 'button_style' => 'square']);

        $this->actingAs($admin)->put(route('admin.customization.update'), $tokens)->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('--brand-primary: #5b3df5', false); // brouillon invisible du public

        $this->actingAs($admin)->get(route('admin.customization.preview'))->assertRedirect(route('home'));
        $this->actingAs($admin)->get('/')->assertSee('#5b3df5', false)->assertSee('data-theme-preview', false);

        $this->actingAs($admin)->post(route('admin.customization.publish'))->assertRedirect();
        auth()->logout();
        $this->flushSession();
        $this->get('/')->assertSee('#5b3df5', false)->assertDontSee('data-theme-preview', false);

        // Nouvelle publication puis restauration de la version précédente.
        $this->actingAs($admin)->put(route('admin.customization.update'), array_merge($tokens, ['color_primary' => '#0b5563', 'then' => 'publish']));
        $previous = Theme::query()->where('status', 'archived')->latest('id')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.customization.restore', $previous))->assertRedirect();
        $this->assertSame('#5b3df5', app(ThemeService::class)->tokens(app(ThemeService::class)->draft())['color_primary']);

        $this->actingAs($admin)->post(route('admin.customization.reset'));
        $this->assertSame(ThemeService::DEFAULTS['color_primary'], app(ThemeService::class)->tokens(app(ThemeService::class)->draft())['color_primary']);
    }

    public function test_theme_values_are_validated_and_cannot_inject_css(): void
    {
        $admin = $this->user(Role::Admin);
        $tokens = array_merge(ThemeService::DEFAULTS, ['color_primary' => 'red;}body{display:none', 'font_body' => 'comic']);
        $this->actingAs($admin)->put(route('admin.customization.update'), $tokens)->assertSessionHasErrors(['color_primary', 'font_body']);

        $css = app(ThemeService::class)->css(['color_primary' => '#fff;}x{', 'radius' => 'huge']);
        $this->assertStringNotContainsString('}x{', $css);
    }

    public function test_live_preview_variables_and_contrast_warnings(): void
    {
        $this->actingAs($this->user(Role::Admin))
            ->postJson(route('admin.customization.variables'), ['tokens' => array_merge(ThemeService::DEFAULTS, ['color_text' => '#eeeeee'])])
            ->assertOk()
            ->assertJsonPath('vars.--brand-primary', ThemeService::DEFAULTS['color_primary'])
            ->assertJson(fn ($json) => $json->where('warnings', fn ($w) => collect($w)->contains(fn ($m) => str_contains($m, 'Texte sur l’arrière-plan')))->etc());
    }

    public function test_logo_upload_is_sanitized_and_applied_after_publication(): void
    {
        $admin = $this->user(Role::Admin);
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><script>alert(1)</script><circle cx="10" cy="10" r="8"/></svg>');

        // Identité visuelle : distincte du thème, appliquée dès l'enregistrement (pas de brouillon).
        $this->actingAs($admin)->post(route('admin.site.identity.upload'), ['slot' => 'main', 'file' => $svg])->assertSessionHasNoErrors();
        $logo = app(\App\Services\IdentityService::class)->logo('main');
        $this->assertStringNotContainsString('<script', Storage::disk('public')->get($logo['path']));
        $this->get('/')->assertSee(Storage::disk('public')->url($logo['path']), false);

        // Le thème ne contient plus de logos ; publier un thème ne les modifie pas.
        $this->actingAs($admin)->post(route('admin.customization.publish'));
        $this->assertSame($logo['path'], app(\App\Services\IdentityService::class)->logo('main')['path']);

        $this->actingAs($admin)->delete(route('admin.site.identity.remove', 'main'))->assertRedirect();
        $this->assertNull(app(\App\Services\IdentityService::class)->logo('main'));
        $this->actingAs($this->user(Role::Editor))->get(route('admin.site.identity.edit'))->assertForbidden();
    }

    public function test_only_authorized_users_can_customize(): void
    {
        $this->actingAs($this->user(Role::Editor))->get(route('admin.customization.edit'))->assertForbidden();
        $this->actingAs($this->user(Role::Editor))->post(route('admin.customization.publish'))->assertForbidden();
        $this->actingAs($this->user(Role::Admin))->get(route('admin.customization.edit'))->assertOk()->assertSee('Aperçu en direct');
    }

    public function test_compact_design_tokens_are_centralized(): void
    {
        $css = file_get_contents(resource_path('css/theme.css'));
        foreach (['--spacing-xs: 0.25rem', '--spacing-md: 0.5rem', '--spacing-xl: 1rem', '--button-height: 2.5rem', '--input-height: 2.5rem',
            '--card-padding: 0.75rem', '--font-size-base: 0.8125rem', '--border-radius-md: 0.375rem'] as $token) {
            $this->assertStringContainsString($token, $css);
        }
        $this->assertStringContainsString('pointer: coarse', $css, 'cibles tactiles préservées sur mobile');
    }
}
