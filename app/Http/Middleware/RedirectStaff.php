<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps staff out of the submission panel. They do the same work in the admin panel.
 */
class RedirectStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        return $user?->isStaff() ? redirect()->route('admin.dashboard') : $next($request);
    }
}
