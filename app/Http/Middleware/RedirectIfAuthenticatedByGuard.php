<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticatedByGuard
{
    public function handle(Request $request, Closure $next, string $guard = 'web'): Response
    {
        if (Auth::guard($guard)->check()) {
            return $guard === 'vendor'
                ? redirect()->route('vendor.dashboard')
                : redirect()->route('dashboard');
        }

        return $next($request);
    }
}
