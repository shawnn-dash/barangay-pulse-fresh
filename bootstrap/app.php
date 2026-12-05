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
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'password.changed' => \App\Http\Middleware\EnsurePasswordChanged::class,
            'resident.verified' => \App\Http\Middleware\EnsureResidentVerified::class,
        ]);

        // Opening a section clears its red number in the sidebar (live notifications).
        $middleware->web(append: [\App\Http\Middleware\MarkNotificationsSeen::class]);

    // Keep your existing redirects below.

        // Unauthenticated visitors of a protected URL are sent to the matching login page.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('admin', 'admin/*', 'superadmin', 'superadmin/*') ? '/admin/login' : '/'
        );

        // Already-authenticated users who open a guest-only page (login/register)
        // are sent to the dashboard that matches their role.
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->user()?->dashboardPath() ?? '/resident/dashboard'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
