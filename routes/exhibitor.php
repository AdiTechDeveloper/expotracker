<?php

use App\Http\Controllers\Exhibitor;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'auth.session', 'password.changed', 'role:exhibitor'])
    ->prefix('exhibitor')->name('exhibitor.')->group(function () {
        Route::get('/', [Exhibitor\DashboardController::class, 'index'])->name('dashboard');
    });
