<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\EnforceHttps;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\RedirectStaff;
use App\Http\Middleware\SecurePanel;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Last of the global ones: TrustProxies must first say whether the visitor used HTTPS.
        $middleware->append(EnforceHttps::class);
        $middleware->throttleApi();
        $middleware->web(append: EnsureAccountIsActive::class);
        // Before the login check, so that an ended session leads to the sign-in page.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EnsureAccountIsActive::class);
        // Also before it, so that staff are not asked to sign in as a contributor.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: RedirectStaff::class);
        $middleware->group('staff', ['auth:admin', EnsureTwoFactor::class]);
        $middleware->alias(['not-staff' => RedirectStaff::class, 'panel' => SecurePanel::class]);
        // The API never redirects: guests get a 401.
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is('api/*') => null,
            $request->is('admin', 'admin/*') => route('login'),
            default => route('contribute.sign-in'),
        });
        // Only the staff sign-in pages are for guests alone.
        $middleware->redirectUsersTo('/admin');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(fn (Throwable $e, Request $request) => (new ApiExceptionRenderer)($e, $request));
    })->create();
