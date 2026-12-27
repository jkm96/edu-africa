<?php

use App\Http\Controllers\ConfirmSubmissionController;
use App\Http\Controllers\ContributeController;
use App\Http\Controllers\SignInController;
use App\Livewire\Admin;
use App\Livewire\Contribute;
use App\Services\Admin\DashboardStats;
use App\Support\Legal;
use App\Support\Seo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

// Public pages. Signed-in staff are sent to the admin panel.
Route::get('/', function (DashboardStats $stats) {
    return view('welcome', ['catalogue' => Cache::remember('homepage.catalogue', 300, $stats->catalogue(...))]);
})->middleware(['panel', 'not-staff'])->name('home');

// The documentation. "composer docs" writes these files; the addresses in them must be this site's own.
Route::middleware('not-staff')->group(function () {
    Route::view('docs', 'scribe.index')->name('scribe');
    foreach (['openapi' => ['openapi.yaml', 'application/yaml'], 'postman' => ['collection.json', 'application/json']] as $name => [$file, $type]) {
        Route::get("docs.{$name}", fn () => response(
            str_replace('http://localhost', rtrim((string) config('app.url'), '/'), (string) file_get_contents(base_path("docs/{$file}"))),
            headers: ['Content-Type' => $type],
        ))->name("scribe.{$name}");
    }
});

// For search engines. Without the web group, so that they start no session and set no cookies.
Route::withoutMiddleware('web')->group(function () {
    Route::get('robots.txt', fn () => response(
        "User-agent: *\nDisallow: /api/\n\nSitemap: ".Seo::page('sitemap')."\n",
        headers: ['Content-Type' => 'text/plain; charset=UTF-8'],
    ))->name('robots');
    Route::get('sitemap.xml', fn () => response(
        '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
        .implode('', array_map(fn (string $route) => '<url><loc>'.e(Seo::page($route))."</loc></url>\n", Seo::routes()))
        ."</urlset>\n",
        headers: ['Content-Type' => 'application/xml'],
    ))->name('sitemap');
});

// Staff can open these too.
Route::middleware('panel')->group(function () {
    foreach (['privacy', 'terms'] as $page) {
        Route::get($page, function () use ($page) {
            abort_unless(Legal::ready(), 404);

            return view("legal.{$page}");
        })->name($page);
    }
});

Route::middleware(['panel', 'not-staff', 'signed:relative', 'throttle:30,1'])->group(function () {
    Route::get('submissions/{submission}/confirm', [ConfirmSubmissionController::class, 'show'])->name('submissions.confirm');
    Route::post('submissions/{submission}/confirm', [ConfirmSubmissionController::class, 'store']);
});

// Submission panel
Route::middleware('panel')->prefix('contribute')->name('contribute.')->group(function () {
    Route::middleware(['not-staff', 'throttle:30,1'])->controller(SignInController::class)->group(function () {
        Route::get('sign-in', 'create')->name('sign-in');
        Route::post('sign-in', 'store');
        Route::get('sign-in/{token}', 'confirm')->name('sign-in.confirm');
        Route::post('sign-in/{token}', 'login');
    });
    Route::post('sign-out', [SignInController::class, 'destroy'])->name('sign-out');

    Route::middleware('not-staff')->group(function () {
        Route::get('/', Contribute\Find::class)->name('home');
        Route::get('new', Contribute\Submit::class)->name('create');
        Route::get('correct/{institution:slug}', Contribute\Submit::class)->name('correct');
        Route::get('track', [ContributeController::class, 'track'])->middleware('throttle:track')->name('track');
        Route::get('mine', Contribute\Mine::class)->middleware('auth:web')->name('mine');

        Route::middleware(['auth:web', 'can:import'])->controller(ContributeController::class)->group(function () {
            Route::get('import', 'import')->name('import');
            Route::post('import', 'storeImport')->middleware('throttle:10,1');
            Route::get('import/template', 'template')->name('import.template');
        });
    });
});

// Admin panel. Fortify adds the sign-in pages.
Route::middleware('panel')->prefix('admin')->name('admin.')->group(function () {
    Route::get('invitation/{admin}', [SignInController::class, 'invitation'])->middleware(['signed:relative', 'throttle:10,1'])->name('invitation');
    Route::middleware(['auth:admin', 'password.confirm'])->group(function () {
        Route::view('two-factor', 'auth.two-factor')->name('two-factor');
        Route::get('two-factor/recovery-codes', [SignInController::class, 'recoveryCodes'])->name('two-factor.codes');
    });

    Route::middleware('staff')->group(function () {
        Route::get('/', Admin\Dashboard::class)->name('dashboard');
        Route::get('submissions', Admin\Queue::class)->name('queue');
        Route::get('submissions/{submission}', Admin\SubmissionPage::class)->name('submission');
        Route::get('batches', Admin\Batches::class)->name('batches');
        Route::get('batches/{batch}', Admin\BatchPage::class)->whereUlid('batch')->name('batch');
        Route::get('institutions', Admin\Institutions::class)->name('institutions');
        Route::get('institutions/new', Admin\InstitutionCreate::class)->name('institution.create');
        Route::get('institutions/{institution}', Admin\InstitutionPage::class)->name('institution');
        Route::controller(ContributeController::class)->group(function () {
            Route::get('import', 'import')->name('import');
            Route::post('import', 'storeImport')->middleware('throttle:10,1');
            Route::get('import/template', 'template')->name('import.template');
        });
        Route::get('tags', Admin\Tags::class)->name('tags');
        Route::get('profile', Admin\Profile::class)->name('profile');
        Route::middleware('password.confirm:password.confirm,1800')->group(function () {
            Route::get('users', Admin\Team::class)->name('team');
            Route::get('users/contributors', Admin\Contributors::class)->name('contributors');
            Route::get('users/senders', Admin\Senders::class)->name('senders');
        });
    });
});
