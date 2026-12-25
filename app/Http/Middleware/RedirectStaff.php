<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps signed-in staff in the admin panel, away from every public page.
 */
class RedirectStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        return Auth::guard('admin')->check() ? redirect()->route('admin.dashboard') : $next($request);
    }
}
