<?php

use App\Http\Controllers\DuplicateCheckController;
use App\Http\Controllers\Exhibitor;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\OcrController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'auth.session', 'password.changed', 'role:exhibitor'])
    ->prefix('exhibitor')->name('exhibitor.')->group(function () {
        Route::get('/', [Exhibitor\DashboardController::class, 'index'])->name('dashboard');
        Route::post('context', [Exhibitor\EventContextController::class, 'update'])->name('context');
        Route::get('profile', Exhibitor\ProfileController::class)->name('profile');

        Route::post('ocr', OcrController::class)->middleware('throttle:ocr')->name('ocr');

        Route::get('leads', [Exhibitor\LeadController::class, 'index'])->name('leads.index');
        Route::post('leads/export', [ExportController::class, 'store'])->middleware('throttle:exports')->name('leads.export');
        Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
        Route::get('leads/create', [Exhibitor\LeadController::class, 'create'])->name('leads.create');
        Route::post('leads', [Exhibitor\LeadController::class, 'store'])->middleware('throttle:leads')->name('leads.store');
        Route::post('leads/check-duplicate', DuplicateCheckController::class)->middleware('throttle:60,1')->name('leads.duplicate-check');
        Route::get('leads/{lead}/saved', [Exhibitor\LeadController::class, 'saved'])->name('leads.saved');
        Route::get('leads/{lead}', [Exhibitor\LeadController::class, 'show'])->name('leads.show');
        Route::get('leads/{lead}/edit', [Exhibitor\LeadController::class, 'edit'])->name('leads.edit');
        Route::put('leads/{lead}', [Exhibitor\LeadController::class, 'update'])->name('leads.update');
    });
