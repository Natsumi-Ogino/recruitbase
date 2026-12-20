<?php

use App\Http\Controllers\ApplicantController;
use App\Http\Middleware\EnsureSessionIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::view('/dashboard', 'dashboard')
    ->middleware(['auth', EnsureSessionIsActive::class])
    ->name('dashboard');

Route::middleware(['auth', EnsureSessionIsActive::class])->group(function (): void {
    Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants.index');
    Route::get('/applicants/create', [ApplicantController::class, 'create'])->name('applicants.create');
    Route::post('/applicants', [ApplicantController::class, 'store'])->middleware('throttle:applicant-writes')->name('applicants.store');
    Route::get('/applicants/{applicant}/edit', [ApplicantController::class, 'edit'])->name('applicants.edit');
    Route::patch('/applicants/{applicant}', [ApplicantController::class, 'update'])->middleware('throttle:applicant-writes')->name('applicants.update');
    Route::get('/applicants/{applicant}', [ApplicantController::class, 'show'])->name('applicants.show');
});
