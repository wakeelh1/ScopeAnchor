<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ResolveClientLink;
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
        // On a host the app sits behind a proxy. This makes links use https and the real visitor IP.
        $middleware->trustProxies(at: '*');

        // Short names we use in the route files.
        $middleware->alias([
            'role' => EnsureRole::class,
            'client.link' => ResolveClientLink::class,
        ]);

        // Where a logged in user goes if they open the login page again.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isAdmin()
            ? route('admin.users.index')
            : route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
