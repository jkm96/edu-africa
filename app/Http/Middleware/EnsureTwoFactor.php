<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends staff without two-factor authentication to its setup page. Others pass.
 */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        return $user?->isStaff() && ! $user->canUseAdminPanel()
            ? redirect()->route('admin.two-factor')
            : $next($request);
    }
}
