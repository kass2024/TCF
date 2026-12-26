<?php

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
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'enrolled' => \App\Http\Middleware\EnsureActiveEnrollment::class,
            'single.device' => \App\Http\Middleware\EnsureSingleDevice::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => route(
            $request->routeIs('admin.*') ? 'admin.login' : 'login',
        ));
        $middleware->redirectUsersTo(fn (Request $request) => route(
            $request->user()?->isAdmin() ? 'admin.dashboard' : 'dashboard',
        ));

        $middleware->web(append: [
            \App\Http\Middleware\EnsureAccountActive::class,
            \App\Http\Middleware\EnsureFreeTrialAccess::class,
            \App\Http\Middleware\TrackVisitor::class,
            \App\Http\Middleware\CaptureReferral::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        // Payment providers sign their webhooks with HMAC, not with a CSRF token.
        $middleware->validateCsrfTokens(except: ['stripe/webhook', 'dodo/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
