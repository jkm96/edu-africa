<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureStaff;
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
        $middleware->throttleApi();
        $middleware->web(append: EnsureAccountIsActive::class);
        // Before the login check, so that an ended session leads to the sign-in page.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EnsureAccountIsActive::class);
        $middleware->group('staff', [EnsureStaff::class, EnsureTwoFactor::class]);
        $middleware->alias(['not-staff' => RedirectStaff::class, 'panel' => SecurePanel::class]);
        // The API never redirects: guests get a 401.
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is('api/*') => null,
            $request->is('admin', 'admin/*') => route('login'),
            default => route('contribute.sign-in'),
        });
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isStaff() ? '/admin' : '/contribute');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(fn (Throwable $e, Request $request) => (new ApiExceptionRenderer)($e, $request));
    })->create();
