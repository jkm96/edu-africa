<?php

namespace App\Providers;

use App\Http\Middleware\EnforceHttps;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\RedirectStaff;
use App\Models\Admin;
use App\Models\User;
use App\Services\Contact\ContactService;
use App\Services\Contact\ContactServiceInterface;
use App\Services\Institution\InstitutionService;
use App\Services\Institution\InstitutionServiceInterface;
use App\Services\Location\LocationService;
use App\Services\Location\LocationServiceInterface;
use App\Services\Program\ProgramService;
use App\Services\Program\ProgramServiceInterface;
use App\Services\Submission\SubmissionService;
use App\Services\Submission\SubmissionServiceInterface;
use App\Services\Tag\TagService;
use App\Services\Tag\TagServiceInterface;
use App\Utils\Enums\AdminRole;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use Symfony\Component\Mime\Address;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(InstitutionServiceInterface::class, InstitutionService::class);
        $this->app->bind(LocationServiceInterface::class, LocationService::class);
        $this->app->bind(ProgramServiceInterface::class, ProgramService::class);
        $this->app->bind(TagServiceInterface::class, TagService::class);
        $this->app->bind(ContactServiceInterface::class, ContactService::class);
        $this->app->bind(SubmissionServiceInterface::class, SubmissionService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (EnforceHttps::enabled()) {
            URL::forceScheme('https');
        }

        foreach (AdminRole::ADMIN->abilities() as $ability) {
            Gate::define($ability, fn (User|Admin $user) => $user->hasAbility($ability));
        }

        Password::defaults(fn () => Password::min(12)->letters()->numbers());

        // Livewire repeats these checks on every action, not only when the page opens.
        Livewire::addPersistentMiddleware([EnsureTwoFactor::class, RedirectStaff::class, RequirePassword::class]);

        Event::listen(function (Login $event) {
            if (! in_array($event->guard, EnsureAccountIsActive::GUARDS, true)) {
                return;
            }

            /** @var User|Admin $account */
            $account = $event->user;
            session([EnsureAccountIsActive::sessionKey($event->guard) => $account->session_version]);

            // One identity per browser: staff leave the submission panel.
            if ($event->guard === 'admin') {
                Auth::guard('web')->logout();
            }
        });

        // Every email passes here right before it is sent. Local only: the log must not collect addresses elsewhere.
        Event::listen(function (MessageSending $event) {
            if (app()->isLocal()) {
                $to = implode(', ', array_map(fn (Address $address) => $address->getAddress(), $event->message->getTo()));
                Log::info("Sending email to {$to}: {$event->message->getSubject()}");
            }
        });

        RateLimiter::for('api', function (Request $request) {
            $user = $request->user('sanctum');

            return $user
                ? Limit::perMinute(600)->by(class_basename($user).':'.$user->id)
                : Limit::perMinute(60)->by('ip:'.$request->ip());
        });

        // Opening the empty page is cheap; looking up a reference is what a bot would repeat.
        RateLimiter::for('track', fn (Request $request) => $request->filled('reference')
            ? [Limit::perMinute(10)->by('track:'.$request->ip()), Limit::perHour(100)->by('track-hour:'.$request->ip())]
            : Limit::perMinute(30)->by('track-page:'.$request->ip()));

        // Livewire sends every keystroke of a search and every click here.
        RateLimiter::for('panel', fn (Request $request) => Limit::perMinute(180)->by('panel:'.(($id = Auth::guard('admin')->id()) ? "admin-{$id}" : Auth::guard('web')->id() ?? $request->ip())));
        Livewire::setUpdateRoute(fn ($handle) => Route::post('/livewire/update', $handle)->middleware(['web', 'throttle:panel']));
    }
}
