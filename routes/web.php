<?php

use App\Http\Middleware\EnsureSessionIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::view('/dashboard', 'dashboard')
    ->middleware(['auth', EnsureSessionIsActive::class])
    ->name('dashboard');
