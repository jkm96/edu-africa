<?php

namespace App\Providers;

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
use App\Utils\Enums\UserRole;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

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
        foreach (UserRole::ADMIN->abilities() as $ability) {
            Gate::define($ability, fn (User $user) => $user->hasAbility($ability));
        }

        RateLimiter::for('api', function (Request $request) {
            $user = $request->user('sanctum');

            return $user
                ? Limit::perMinute(600)->by('user:'.$user->id)
                : Limit::perMinute(60)->by('ip:'.$request->ip());
        });

        // Only accepted submissions count, so a typo does not use up the quota.
        RateLimiter::for('submissions', function (Request $request) {
            if ($request->user('sanctum')) {
                return Limit::none();
            }

            $accepted = fn (Response $response) => $response->isSuccessful();

            return [
                Limit::perHour(5)->by('submit-ip:'.$request->ip())->after($accepted),
                Limit::perHour(5)->by('submit-email:'.hash('sha256', Str::lower($request->string('email'))))->after($accepted),
            ];
        });
    }
}
