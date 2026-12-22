<?php

use App\Http\Middleware\AdminSecurity;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class, \App\Http\Middleware\PublicMaintenance::class, \App\Http\Middleware\AjaxResponses::class]);
        $middleware->alias(['admin' => AdminSecurity::class, 'module' => \App\Http\Middleware\EnsureModuleEnabled::class]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        $middleware->replace(\Illuminate\Http\Middleware\TrustProxies::class, \App\Http\Middleware\TrustProxies::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportDuplicates();
        // Jamais de secrets dans la session après une erreur de validation.
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'access_key', 'secret_key', 'client_secret', 'access_token', 'refresh_token', 'bot_token', 'api_key', 'app_secret', 'credentials']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('admin/apercu') || $request->expectsJson());
    })->create();
