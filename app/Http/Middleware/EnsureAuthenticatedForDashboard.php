<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticatedForDashboard
{
    /**
     * Protect dashboard and workspace routes so only authenticated users can access them.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()
                ->guest(route('login'))
                ->with('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        }

        return $next($request);
    }
}
