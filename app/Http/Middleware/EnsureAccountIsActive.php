<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends sessions of disabled users, and sessions from before a role or password change.
 */
class EnsureAccountIsActive
{
    public const SESSION_KEY = 'session_version';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = Auth::guard('web')->user();

        if ($user !== null && ($user->isDisabled() || (int) $request->session()->get(self::SESSION_KEY, 0) !== $user->session_version)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
