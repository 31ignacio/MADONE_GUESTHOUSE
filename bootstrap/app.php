<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        $middleware->alias(['active' => \App\Http\Middleware\EnsureUserIsActive::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Les règles métier lèvent des DomainException : message clair, formulaire conservé.
        $exceptions->render(function (\DomainException $e, $request) {
            if ($request->expectsJson()) return response()->json(['message' => $e->getMessage()], 422);
            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
