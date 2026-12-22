<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Album;
use App\Models\Category;
use App\Models\Page;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Service;
use App\Models\Site;
use App\Models\Slide;
use App\Models\User;
use App\Models\Video;
use App\Policies\ContentPolicy;
use App\Policies\UserPolicy;
use App\Services\AuditLogger;
use App\Support\Permissions;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AuditLogger::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('fr');
        Model::shouldBeStrict(! $this->app->isProduction());
        Paginator::defaultView('components.pagination');

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        $this->registerAuthorization();
        $this->registerRateLimiters();
        $this->registerPasswordRules();
        $this->registerViewData();
    }

    /**
     * Contrôle d'accès côté serveur : Policies par type de contenu et Gates
     * pour les fonctions transverses. Le super administrateur a tous les droits.
     */
    private function registerAuthorization(): void
    {
        foreach ([Page::class, Service::class, Post::class, Album::class, Photo::class, Video::class, Slide::class, Category::class, Site::class] as $model) {
            Gate::policy($model, ContentPolicy::class);
        }
        Gate::policy(User::class, UserPolicy::class);

        Gate::before(fn (User $user) => $user->is_active && $user->hasRole(Role::SuperAdmin) ? true : null);

        // Une Gate par permission (config/permissions.php), vérifiée côté serveur.
        foreach (array_keys(Permissions::all()) as $permission) {
            Gate::define($permission, fn (User $user) => Permissions::check($user, $permission));
        }
        Gate::define('access-admin', fn (User $user) => $user->is_active);
        Gate::define('permissions.manage', fn (User $user) => false); // super administrateur uniquement (Gate::before)

        // Noms historiques conservés comme alias.
        foreach (['manage-settings' => 'settings.manage', 'view-audit' => 'audit.view', 'manage-structure' => 'structure.manage',
            'manage-sites' => 'sites.manage', 'manage-messages' => 'messages.manage'] as $alias => $permission) {
            Gate::define($alias, fn (User $user) => Permissions::check($user, $permission));
        }
    }

    /**
     * Limitation de débit. Les blocages sont journalisés dans le canal
     * « security » pour surveiller les tentatives suspectes.
     */
    private function registerRateLimiters(): void
    {
        $logged = function (string $event) {
            return function (Request $request, array $headers) use ($event) {
                app(AuditLogger::class)->security($event, 'Limite atteinte sur '.$request->path());

                return back()->withInput($request->except(['password', 'password_confirmation', 'code']))
                    ->withErrors(['throttle' => 'Trop de tentatives. Réessayez dans '.($headers['Retry-After'] ?? 60).' secondes.'])
                    ->withHeaders($headers);
            };
        };

        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinute(3)->by('contact:'.$request->ip())->response($logged('contact.throttled')),
            Limit::perDay(20)->by('contact-day:'.$request->ip())->response($logged('contact.throttled')),
        ]);

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)->by('login-ip:'.$request->ip())->response($logged('login.ip_throttled')));

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinutes(15, 5)->by('reset:'.$request->ip())->response($logged('password_reset.throttled')));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by('2fa:'.$request->session()->get('login.2fa.id').'|'.$request->ip())->response($logged('two_factor.throttled')));

        // Diffusion sociale : appels par minute et par plateforme (job PublishToSocialNetwork).
        RateLimiter::for('social-publish', fn (object $job) => Limit::perMinute(
            (int) config('social.rate_limits.'.$job->platform(), config('social.rate_limits.default'))
        )->by('social:'.$job->platform()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(120)->by('webhook:'.$request->ip()));

        RateLimiter::for('appointments', fn (Request $request) => [
            Limit::perMinute(5)->by('rdv:'.$request->ip())->response($logged('appointment.throttled')),
            Limit::perDay(20)->by('rdv-day:'.$request->ip())->response($logged('appointment.throttled')),
        ]);

        RateLimiter::for('admin-uploads', fn (Request $request) => Limit::perMinute(60)->by('upload:'.$request->user()?->id));
    }

    private function registerPasswordRules(): void
    {
        Password::defaults(function () {
            $rule = Password::min(12)->letters()->mixedCase()->numbers()->symbols();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }

    /** Données partagées par les gabarits publics (mises en cache). */
    private function registerViewData(): void
    {
        // Notification « publication d'un événement » (immédiate ou programmée).
        Post::saved(function (Post $post) {
            if ($post->isEvent() && $post->status === \App\Enums\ContentStatus::Published && ($post->wasRecentlyCreated || $post->wasChanged('status'))) {
                \App\Support\Notifier::send('content', new \App\Notifications\EventPublished($post));
            }
        });

        View::composer(['components.layouts.public', 'components.content-contacts', 'partials.*', 'public.*'], function ($view) {
            $themes = app(\App\Services\ThemeService::class);
            $preview = request()->hasSession() && request()->session()->get('theme_preview') && Permissions::check(auth()->user(), 'theme.manage');
            $theme = $preview ? $themes->draft() : $themes->published();
            $view->with('currentTheme', $theme);
            $view->with('themePreview', $preview);
            $view->with('themeCss', $preview ? $themes->css($theme->tokens ?? []) : Cache::rememberForever('theme.css', fn () => $themes->publishedCss()));
            $view->with('settings', Settings::all());
            $view->with('contactProfiles', Cache::rememberForever('contact.widget', fn () => \App\Models\ContactProfile::query()->active()
                ->where('show_in_widget', true)->with(['activeChannels', 'site'])->get()->filter(fn ($p) => $p->activeChannels->isNotEmpty())->values()));
            $view->with('navSites', Cache::rememberForever('nav.sites', fn () => Site::query()->active()->get()));
            $view->with('navPages', Cache::rememberForever('nav.pages', fn () => Page::query()->published()
                ->where('section', 'institution')->where('slug', '!=', 'presentation')->orderBy('sort_order')->get(['id', 'title', 'slug', 'icon'])));
        });

        // Invalidation des caches de navigation et du plan du site après chaque modification.
        $flush = function () {
            Cache::forget('contact.widget');
            Cache::forget('nav.sites');
            Cache::forget('nav.pages');
            Cache::forget('sitemap.xml');
        };
        foreach ([Site::class, Page::class, Service::class, Post::class, Album::class, Video::class, \App\Models\ContactProfile::class, \App\Models\ContactChannel::class] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }
    }
}
