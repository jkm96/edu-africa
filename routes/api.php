<?php

use App\Http\Controllers\Api\InstitutionController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\SubmissionController;
use App\Http\Controllers\Api\SubmissionReviewController;
use Illuminate\Support\Facades\Route;

/*
| Served under /api/v1. Abilities (write, delete, import, review) are listed in UserRole.
*/

// Public
Route::apiResource('institutions', InstitutionController::class)->only(['index', 'show']);
Route::get('institutions/{institution}/programs', [InstitutionController::class, 'programs']);
Route::apiResource('locations', LocationController::class)->only(['index', 'show']);
Route::apiResource('programs', ProgramController::class)->only(['index', 'show']);

Route::post('submissions', [SubmissionController::class, 'store'])->middleware('throttle:submissions');
Route::get('submissions/{submission}', [SubmissionController::class, 'status']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('submissions/import', [SubmissionController::class, 'import'])->middleware('can:import');

    Route::middleware('can:write')->group(function () {
        Route::apiResource('institutions', InstitutionController::class)->only(['store', 'update']);
        Route::apiResource('locations', LocationController::class)->only(['store', 'update']);
        Route::apiResource('programs', ProgramController::class)->only(['store', 'update']);
    });

    Route::middleware('can:delete')->group(function () {
        Route::apiResource('institutions', InstitutionController::class)->only('destroy');
        Route::apiResource('locations', LocationController::class)->only('destroy');
        Route::apiResource('programs', ProgramController::class)->only('destroy');
        Route::post('admin/institutions/{id}/restore', [InstitutionController::class, 'restore'])->whereNumber('id');
    });

    Route::middleware('can:review')->prefix('admin/submissions')->controller(SubmissionReviewController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('bulk-review', 'bulkReview');
        Route::get('batches/{batch}', 'batch')->whereUlid('batch')->name('submissions.batch');
        Route::post('batches/{batch}/revert', 'revertBatch')->whereUlid('batch');
        Route::get('{submission}', 'show');
        Route::post('{submission}/approve', 'approve');
        Route::post('{submission}/reject', 'reject');
        Route::post('{submission}/revert', 'revert');
    });
});
