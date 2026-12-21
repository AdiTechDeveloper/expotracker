<?php

use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\SecurityController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
| Fortify registers: login, logout, forgot/reset password, two-factor challenge,
| password confirmation and the /user/two-factor-* endpoints.
*/

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/', HomeController::class)->middleware('password.changed')->name('home');

    Route::get('/change-password', [ChangePasswordController::class, 'edit'])->name('password.change');
    Route::put('/change-password', [ChangePasswordController::class, 'update'])->name('password.change.update');

    Route::middleware('password.changed')->group(function () {
        Route::get('/security', [SecurityController::class, 'show'])->name('security.show');
        Route::put('/security/password', [ChangePasswordController::class, 'update'])->name('security.password');
    });
});

require __DIR__.'/admin.php';
require __DIR__.'/exhibitor.php';
