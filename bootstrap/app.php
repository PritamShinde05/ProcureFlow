<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureVendorIsActive;
use App\Http\Middleware\RedirectIfAuthenticatedByGuard;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->prefix('vendor')
                ->name('vendor.')
                ->group(base_path('routes/vendor.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'active.user' => EnsureUserIsActive::class,
            'active.vendor' => EnsureVendorIsActive::class,
            'guest.guard' => RedirectIfAuthenticatedByGuard::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('vendor/*') || $request->is('vendor')) {
                return route('vendor.login');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
