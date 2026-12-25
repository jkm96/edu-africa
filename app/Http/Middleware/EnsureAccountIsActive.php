<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends sessions of disabled accounts, and sessions from before a role or password change.
 */
class EnsureAccountIsActive
{
    public const GUARDS = ['web', 'admin'];

    public static function sessionKey(string $guard): string
    {
        return "session_version_{$guard}";
    }

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::GUARDS as $guard) {
            /** @var User|Admin|null $account */
            $account = Auth::guard($guard)->user();

            if ($account !== null && ($account->isDisabled() || (int) $request->session()->get(self::sessionKey($guard), 0) !== $account->session_version)) {
                Auth::guard($guard)->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        return $next($request);
    }
}
