<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends staff without two-factor authentication to its setup page. Use it after auth:admin.
 */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();

        return $admin?->canUseAdminPanel() ? $next($request) : redirect()->route('admin.two-factor');
    }
}
