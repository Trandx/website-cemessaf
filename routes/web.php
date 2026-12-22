<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\ThemePreviewController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Site public
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');

Route::get('/le-cemessaf', [InstitutionController::class, 'index'])->name('institution.index');
Route::get('/le-cemessaf/{page:slug}', [InstitutionController::class, 'show'])->name('institution.show');
Route::get('/informations/{page:slug}', [InstitutionController::class, 'information'])->name('information.show');

Route::get('/nos-centres', [SiteController::class, 'index'])->name('sites.index');
Route::get('/nos-centres/{site:slug}', [SiteController::class, 'show'])->name('sites.show');

Route::get('/services', [ServiceController::class, 'index'])->defaults('kind', 'service')->name('services.index');
Route::get('/services/{service:slug}', [ServiceController::class, 'show'])->defaults('kind', 'service')->name('services.show');
Route::get('/activites', [ServiceController::class, 'index'])->defaults('kind', 'activity')->name('activities.index');
Route::get('/activites/{service:slug}', [ServiceController::class, 'show'])->defaults('kind', 'activity')->name('activities.show');

Route::get('/actualites', [PostController::class, 'index'])->defaults('type', 'news')->name('news.index');
Route::get('/actualites/{post:slug}', [PostController::class, 'show'])->defaults('type', 'news')->name('news.show');
Route::get('/evenements', [PostController::class, 'index'])->defaults('type', 'event')->name('events.index');
Route::get('/evenements/{post:slug}', [PostController::class, 'show'])->defaults('type', 'event')->name('events.show');

Route::get('/galerie', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/galerie/{album:slug}', [GalleryController::class, 'show'])->name('gallery.show');
Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
Route::get('/videos/{video:slug}', [VideoController::class, 'show'])->name('videos.show');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

// Prise de rendez-vous et suivi (module désactivable : CMS › Extensions)
Route::middleware('module:appointments')->group(function () {
    Route::get('/rendez-vous', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/rendez-vous', [AppointmentController::class, 'store'])->middleware('throttle:appointments')->name('appointments.store');
    Route::get('/rendez-vous/whatsapp', [AppointmentController::class, 'whatsapp'])->name('appointments.whatsapp');
    Route::get('/rendez-vous/suivi', [AppointmentController::class, 'track'])->name('appointments.track');
    Route::post('/rendez-vous/suivi', [AppointmentController::class, 'lookup'])->middleware('throttle:appointments')->name('appointments.lookup');
    Route::get('/rendez-vous/suivi/{reference}', [AppointmentController::class, 'show'])->where('reference', 'RDV-[0-9A-Z-]+')->name('appointments.show');
});

// Aperçu du thème (brouillon) : réservé aux utilisateurs autorisés
Route::get('/apercu-theme/quitter', [ThemePreviewController::class, 'exit'])->name('theme.preview.exit');

// Webhooks des plateformes (signature vérifiée, sans session ni CSRF)
Route::prefix('webhooks')->middleware('throttle:webhooks')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->group(function () {
    Route::get('meta', [WebhookController::class, 'metaVerify'])->name('webhooks.meta.verify');
    Route::post('meta', [WebhookController::class, 'meta'])->name('webhooks.meta');
    Route::post('telegram/{integration}', [WebhookController::class, 'telegram'])->whereNumber('integration')->name('webhooks.telegram');
});

Route::get('/documents/{document}/telecharger', DocumentController::class)->whereNumber('document')->name('documents.download');
Route::get('/fichiers/{path}', \App\Http\Controllers\FileController::class)->where('path', '[A-Za-z0-9._/-]+')->middleware('throttle:120,1')->name('files.show');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('connexion', [Auth\LoginController::class, 'create'])->name('login');
        Route::post('connexion', [Auth\LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
        Route::get('deux-facteurs', [Auth\TwoFactorChallengeController::class, 'create'])->name('two-factor');
        Route::post('deux-facteurs', [Auth\TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.store');
        Route::get('mot-de-passe-oublie', [Auth\PasswordResetController::class, 'request'])->name('password.request');
        Route::post('mot-de-passe-oublie', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
        Route::get('reinitialiser/{token}', [Auth\PasswordResetController::class, 'edit'])->name('password.reset');
        Route::post('reinitialiser', [Auth\PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('deconnexion', [Auth\LoginController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::post('apercu', Admin\MarkdownPreviewController::class)->name('markdown.preview');

        Route::resource('pages', Admin\PageController::class)->except('show');
        Route::resource('services', Admin\ServiceController::class)->except('show');
        Route::resource('posts', Admin\PostController::class)->except('show');
        Route::resource('videos', Admin\VideoController::class)->except('show');
        Route::resource('slides', Admin\SlideController::class)->except('show');

        // CMS › Stockage (disques RustFS / S3)
        Route::get('cms/stockage', [Admin\Cms\StorageController::class, 'index'])->name('cms.storage.index');
        Route::get('cms/stockage/espaces/{role}', [Admin\Cms\StorageController::class, 'editSpace'])->whereIn('role', ['public', 'prive'])->name('cms.storage.space');
        Route::put('cms/stockage/espaces/{role}', [Admin\Cms\StorageController::class, 'updateSpace'])->whereIn('role', ['public', 'prive'])->name('cms.storage.space.update');
        Route::post('cms/stockage/espaces/{role}/tester', [Admin\Cms\StorageController::class, 'testSpace'])->whereIn('role', ['public', 'prive'])->middleware('throttle:20,1')->name('cms.storage.space.test');
        Route::post('cms/stockage/disques/{disk}/tester', [Admin\Cms\StorageController::class, 'testDisk'])->middleware('throttle:20,1')->name('cms.storage.test-disk');
        Route::delete('cms/stockage/disques/{disk}', [Admin\Cms\StorageController::class, 'destroySpace'])->name('cms.storage.destroy');
        Route::get('cms/stockage/connexions/{connection}', [Admin\Cms\StorageController::class, 'editConnection'])->name('cms.storage.connection');
        Route::put('cms/stockage/connexions/{connection}', [Admin\Cms\StorageController::class, 'updateConnection'])->name('cms.storage.connection.update');
        Route::delete('cms/stockage/connexions/{connection}', [Admin\Cms\StorageController::class, 'destroyConnection'])->name('cms.storage.connection.destroy');
        Route::put('cms/stockage/par-defaut', [Admin\Cms\StorageController::class, 'defaults'])->name('cms.storage.defaults');

        // CMS › Médiathèque (page Vue.js + API JSON)
        Route::get('cms/mediatheque', [Admin\Cms\MediaLibraryController::class, 'page'])->name('cms.media.index');
        Route::prefix('api/medias')->name('api.media.')->controller(Admin\Cms\MediaLibraryController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('throttle:120,1')->name('store');
            Route::get('dossiers', 'folders')->name('folders');
            Route::post('dossiers', 'storeFolder')->name('folders.store');
            Route::patch('dossiers/{folder}', 'updateFolder')->name('folders.update');
            Route::delete('dossiers/{folder}', 'destroyFolder')->name('folders.destroy');
            Route::post('deplacer', 'move')->name('move');
            Route::post('synchroniser', 'sync')->middleware('throttle:6,1')->name('sync');
            Route::get('{file}', 'show')->whereNumber('file')->name('show');
            Route::patch('{file}', 'update')->whereNumber('file')->name('update');
            Route::delete('{file}', 'destroy')->whereNumber('file')->name('destroy');
        });

        // Page d'accueil : choix et ordre des sections
        Route::get('page-accueil', [Admin\HomePageController::class, 'edit'])->name('home.edit');
        Route::put('page-accueil', [Admin\HomePageController::class, 'update'])->name('home.update');
        Route::post('page-accueil/blocs', [Admin\HomePageController::class, 'store'])->name('home.store');
        Route::delete('page-accueil/blocs/{section}', [Admin\HomePageController::class, 'destroy'])->name('home.destroy');
        Route::post('page-accueil/par-defaut', [Admin\HomePageController::class, 'reset'])->name('home.reset');
        Route::resource('sites', Admin\SiteController::class)->except('show');
        Route::resource('categories', Admin\CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::resource('albums', Admin\AlbumController::class)->except('show');
        Route::post('albums/{album}/photos', [Admin\PhotoController::class, 'store'])->middleware('throttle:admin-uploads')->name('albums.photos.store');
        Route::patch('photos/{photo}', [Admin\PhotoController::class, 'update'])->name('photos.update');
        Route::post('photos/{photo}/couverture', [Admin\PhotoController::class, 'cover'])->name('photos.cover');
        Route::delete('photos/{photo}', [Admin\PhotoController::class, 'destroy'])->name('photos.destroy');

        Route::delete('documents/{document}', [Admin\DocumentController::class, 'destroy'])->name('documents.destroy');
        Route::get('documents/{document}', [Admin\DocumentController::class, 'show'])->name('documents.show');
        Route::patch('publication/{type}/{id}', Admin\PublicationController::class)
            ->whereIn('type', ['pages', 'services', 'posts', 'videos', 'slides', 'albums'])->whereNumber('id')->name('publication.toggle');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

        Route::resource('users', Admin\UserController::class)->except('show');
        // Ancienne adresse des paramètres généraux (favoris) : Site web › Général.
        Route::get('parametres', fn () => redirect()->route('admin.site.settings', 'general', 301))->name('settings.edit');
        Route::get('journal', Admin\AuditLogController::class)->name('audit.index');

        // Notifications internes
        Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{id}/lue', [Admin\NotificationController::class, 'read'])->name('notifications.read');
        Route::post('notifications/tout-lire', [Admin\NotificationController::class, 'readAll'])->name('notifications.read-all');

        // Rendez-vous
        Route::get('rendez-vous', [Admin\AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('rendez-vous/{appointment}', [Admin\AppointmentController::class, 'show'])->name('appointments.show');
        Route::post('rendez-vous/{appointment}/statut', [Admin\AppointmentController::class, 'status'])->name('appointments.status');
        Route::post('rendez-vous/{appointment}/commentaire', [Admin\AppointmentController::class, 'comment'])->name('appointments.comment');

        // Diffusions sociales (historique et suivi)
        Route::get('diffusions', [Admin\SocialPublicationController::class, 'index'])->name('social.history');
        Route::post('diffusions/{publication}/relancer', [Admin\SocialPublicationController::class, 'retry'])->name('social.retry');
        Route::post('diffusions/{publication}/annuler', [Admin\SocialPublicationController::class, 'cancel'])->name('social.cancel');
        Route::post('diffusions/{publication}/partagee', [Admin\SocialPublicationController::class, 'shared'])->name('social.shared');
        Route::post('posts/{post}/apercu-social', [Admin\SocialPublicationController::class, 'preview'])->name('social.preview');

        // Paramètres : deux espaces (Site web / CMS), cf. App\Support\AdminNavigation
        Route::get('parametres/sections', Admin\SettingsHubController::class)->name('settings.hub');
        Route::get('site/parametres/{section}', [Admin\SettingsSectionController::class, 'edit'])->whereAlpha('section')->name('site.settings');
        Route::put('site/parametres/{section}', [Admin\SettingsSectionController::class, 'update'])->whereAlpha('section')->name('site.settings.update');
        Route::get('cms/parametres/{section}', [Admin\SettingsSectionController::class, 'edit'])->whereAlpha('section')->name('cms.settings');
        Route::put('cms/parametres/{section}', [Admin\SettingsSectionController::class, 'update'])->whereAlpha('section')->name('cms.settings.update');
        Route::get('site/identite', [Admin\Site\IdentityController::class, 'edit'])->name('site.identity.edit');
        Route::put('site/identite', [Admin\Site\IdentityController::class, 'update'])->name('site.identity.update');
        Route::post('site/identite/logos', [Admin\Site\IdentityController::class, 'upload'])->name('site.identity.upload');
        Route::delete('site/identite/logos/{slot}', [Admin\Site\IdentityController::class, 'remove'])->whereIn('slot', ['main', 'secondary', 'dark', 'favicon', 'share'])->name('site.identity.remove');
        Route::get('site/navigation', [Admin\Site\NavigationController::class, 'edit'])->name('site.navigation.edit');
        Route::put('site/navigation', [Admin\Site\NavigationController::class, 'update'])->name('site.navigation.update');
        Route::post('site/navigation/liens', [Admin\Site\NavigationController::class, 'store'])->name('site.navigation.store');
        Route::delete('site/navigation/liens/{item}', [Admin\Site\NavigationController::class, 'destroy'])->name('site.navigation.destroy');
        Route::post('site/navigation/defaut', [Admin\Site\NavigationController::class, 'reset'])->name('site.navigation.reset');
        Route::get('cms/systeme', [Admin\Cms\SystemController::class, 'index'])->name('cms.system');
        Route::post('cms/systeme/cache', [Admin\Cms\SystemController::class, 'clearCache'])->name('cms.system.cache');
        Route::post('cms/systeme/maintenance', [Admin\Cms\SystemController::class, 'maintenance'])->name('cms.system.maintenance');
        Route::post('cms/systeme/taches/relancer', [Admin\Cms\SystemController::class, 'retryFailed'])->name('cms.system.retry');
        Route::delete('cms/systeme/taches/echouees', [Admin\Cms\SystemController::class, 'flushFailed'])->name('cms.system.flush');
        Route::get('cms/extensions', [Admin\Cms\ExtensionController::class, 'index'])->name('cms.extensions');
        Route::put('cms/extensions', [Admin\Cms\ExtensionController::class, 'update'])->name('cms.extensions.update');
        Route::resource('parametres/integrations', Admin\IntegrationController::class)->except('show')->names('integrations')->parameters(['integrations' => 'integration']);
        Route::post('parametres/integrations/{integration}/tester', [Admin\IntegrationController::class, 'test'])->name('integrations.test');
        Route::post('parametres/integrations/{integration}/renouveler', [Admin\IntegrationController::class, 'refresh'])->name('integrations.refresh');
        Route::post('parametres/integrations/{integration}/activation', [Admin\IntegrationController::class, 'toggle'])->name('integrations.toggle');
        Route::resource('parametres/contacts', Admin\ContactProfileController::class)->except('show')->names('contacts')->parameters(['contacts' => 'contact']);
        Route::get('parametres/personnalisation', [Admin\CustomizationController::class, 'edit'])->name('customization.edit');
        Route::put('parametres/personnalisation', [Admin\CustomizationController::class, 'update'])->name('customization.update');
        Route::post('parametres/personnalisation/publier', [Admin\CustomizationController::class, 'publish'])->name('customization.publish');
        Route::post('parametres/personnalisation/defaut', [Admin\CustomizationController::class, 'reset'])->name('customization.reset');
        Route::post('parametres/personnalisation/versions/{theme}', [Admin\CustomizationController::class, 'restore'])->name('customization.restore');
        Route::get('parametres/personnalisation/apercu', [Admin\CustomizationController::class, 'preview'])->name('customization.preview');
        Route::post('parametres/personnalisation/variables', [Admin\CustomizationController::class, 'variables'])->middleware('throttle:120,1')->name('customization.variables');
        Route::get('parametres/rendez-vous', [Admin\AppointmentSettingsController::class, 'edit'])->name('appointment-settings.edit');
        Route::put('parametres/rendez-vous', [Admin\AppointmentSettingsController::class, 'update'])->name('appointment-settings.update');
        Route::get('parametres/notifications', [Admin\NotificationSettingsController::class, 'edit'])->name('notification-settings.edit');
        Route::put('parametres/notifications', [Admin\NotificationSettingsController::class, 'update'])->name('notification-settings.update');
        Route::get('parametres/securite', [Admin\PermissionController::class, 'edit'])->name('permissions.edit');
        Route::put('parametres/securite', [Admin\PermissionController::class, 'update'])->name('permissions.update');

        Route::get('profil', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profil/notifications', [Admin\ProfileController::class, 'notifications'])->name('profile.notifications');
        Route::put('profil', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profil/mot-de-passe', [Admin\ProfileController::class, 'password'])->name('profile.password');
        Route::post('profil/deux-facteurs', [Admin\TwoFactorController::class, 'enable'])->name('profile.two-factor.enable');
        Route::post('profil/deux-facteurs/confirmer', [Admin\TwoFactorController::class, 'confirm'])->name('profile.two-factor.confirm');
        Route::post('profil/deux-facteurs/codes', [Admin\TwoFactorController::class, 'regenerate'])->name('profile.two-factor.codes');
        Route::delete('profil/deux-facteurs', [Admin\TwoFactorController::class, 'disable'])->name('profile.two-factor.disable');
    });
});
