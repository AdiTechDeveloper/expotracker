<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DuplicateCheckController;
use App\Http\Controllers\OcrController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'auth.session', 'password.changed', 'role:super_admin', '2fa.admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // Events
        Route::resource('events', Admin\EventController::class)->except('destroy');
        Route::patch('events/{event}/status', [Admin\EventController::class, 'updateStatus'])->name('events.status');
        Route::delete('events/{event}', [Admin\EventController::class, 'destroy'])->middleware('password.confirm')->name('events.destroy');

        // Exhibitors
        Route::resource('exhibitors', Admin\ExhibitorController::class)->except('destroy');
        Route::patch('exhibitors/{exhibitor}/toggle', [Admin\ExhibitorController::class, 'toggleActive'])->name('exhibitors.toggle');
        Route::delete('exhibitors/{exhibitor}', [Admin\ExhibitorController::class, 'destroy'])->middleware('password.confirm')->name('exhibitors.destroy');
        Route::post('exhibitors/{exhibitor}/credentials', [Admin\ExhibitorCredentialController::class, 'store'])
            ->middleware('password.confirm')->name('exhibitors.credentials');

        // Participations (exhibitor at an event, with stall)
        Route::post('participations', [Admin\ParticipationController::class, 'store'])->name('participations.store');
        Route::put('participations/{participation}', [Admin\ParticipationController::class, 'update'])->name('participations.update');
        Route::patch('participations/{participation}/toggle', [Admin\ParticipationController::class, 'toggle'])->name('participations.toggle');
        Route::delete('participations/{participation}', [Admin\ParticipationController::class, 'destroy'])
            ->middleware('password.confirm')->name('participations.destroy');

        // Enquiry categories
        Route::get('categories', [Admin\EnquiryCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [Admin\EnquiryCategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [Admin\EnquiryCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [Admin\EnquiryCategoryController::class, 'destroy'])
            ->middleware('password.confirm')->name('categories.destroy');

        // Leads
        Route::post('ocr', OcrController::class)->middleware('throttle:ocr')->name('ocr');
        Route::get('leads', [Admin\LeadController::class, 'index'])->name('leads.index');
        Route::get('leads/create', [Admin\LeadController::class, 'create'])->name('leads.create');
        Route::post('leads', [Admin\LeadController::class, 'store'])->middleware('throttle:leads')->name('leads.store');
        Route::post('leads/check-duplicate', DuplicateCheckController::class)->middleware('throttle:60,1')->name('leads.duplicate-check');
        Route::get('leads/{lead}/saved', [Admin\LeadController::class, 'saved'])->name('leads.saved');
        Route::get('leads/{lead}', [Admin\LeadController::class, 'show'])->name('leads.show');
        Route::get('leads/{lead}/edit', [Admin\LeadController::class, 'edit'])->name('leads.edit');
        Route::put('leads/{lead}', [Admin\LeadController::class, 'update'])->name('leads.update');
        Route::delete('leads/{lead}', [Admin\LeadController::class, 'destroy'])->middleware('password.confirm')->name('leads.destroy');
    });
