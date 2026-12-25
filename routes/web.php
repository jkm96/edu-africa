<?php

use App\Http\Controllers\ConfirmSubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('submissions/{submission}/confirm', [ConfirmSubmissionController::class, 'show'])->name('submissions.confirm');
    Route::post('submissions/{submission}/confirm', [ConfirmSubmissionController::class, 'store']);
});
