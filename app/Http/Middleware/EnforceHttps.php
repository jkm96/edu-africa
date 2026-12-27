<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends everyone to HTTPS, but only where APP_URL says that the site has it.
 */
class EnforceHttps
{
    public static function enabled(): bool
    {
        return str_starts_with((string) config('app.url'), 'https://');
    }

    public function handle(Request $request, Closure $next): Response
    {
        // Health checks often come over plain HTTP from inside the network.
        if (! self::enabled() || $request->is('up')) {
            return $next($request);
        }

        if (! $request->secure()) {
            // 308 keeps the method and the body, so that a form or an API call is not lost.
            return redirect()->away(
                rtrim((string) config('app.url'), '/').$request->getRequestUri(),
                $request->isMethodCacheable() ? 301 : 308,
            );
        }

        $response = $next($request);
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000');

        return $response;
    }
}
