<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DuplicateCheckController;
use App\Http\Controllers\ExportController;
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
        Route::post('leads/export', [ExportController::class, 'store'])->middleware(['throttle:exports', 'password.confirm'])->name('leads.export');
        Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
        Route::get('leads/create', [Admin\LeadController::class, 'create'])->name('leads.create');
        Route::post('leads', [Admin\LeadController::class, 'store'])->middleware('throttle:leads')->name('leads.store');
        Route::post('leads/check-duplicate', DuplicateCheckController::class)->middleware('throttle:60,1')->name('leads.duplicate-check');
        Route::get('leads/{lead}/saved', [Admin\LeadController::class, 'saved'])->name('leads.saved');
        Route::get('leads/{lead}', [Admin\LeadController::class, 'show'])->name('leads.show');
        Route::get('leads/{lead}/edit', [Admin\LeadController::class, 'edit'])->name('leads.edit');
        Route::put('leads/{lead}', [Admin\LeadController::class, 'update'])->name('leads.update');
        Route::delete('leads/{lead}', [Admin\LeadController::class, 'destroy'])->middleware('password.confirm')->name('leads.destroy');

        // WhatsApp
        Route::prefix('whatsapp')->name('whatsapp.')->group(function () {
            Route::get('accounts', [Admin\WhatsAppAccountController::class, 'index'])->name('accounts.index');
            Route::get('accounts/create', [Admin\WhatsAppAccountController::class, 'create'])->name('accounts.create');
            Route::post('accounts', [Admin\WhatsAppAccountController::class, 'store'])->middleware('password.confirm')->name('accounts.store');
            Route::get('accounts/{account}/edit', [Admin\WhatsAppAccountController::class, 'edit'])->name('accounts.edit');
            Route::put('accounts/{account}', [Admin\WhatsAppAccountController::class, 'update'])->middleware('password.confirm')->name('accounts.update');
            Route::delete('accounts/{account}', [Admin\WhatsAppAccountController::class, 'destroy'])->middleware('password.confirm')->name('accounts.destroy');
            Route::post('accounts/{account}/test', [Admin\WhatsAppAccountController::class, 'test'])->middleware('throttle:10,1')->name('accounts.test');
            Route::post('accounts/{account}/test-message', [Admin\WhatsAppAccountController::class, 'testMessage'])->middleware('throttle:5,1')->name('accounts.test-message');

            Route::get('templates', [Admin\WhatsAppTemplateController::class, 'index'])->name('templates.index');
            Route::get('templates/create', [Admin\WhatsAppTemplateController::class, 'create'])->name('templates.create');
            Route::post('templates', [Admin\WhatsAppTemplateController::class, 'store'])->name('templates.store');
            Route::get('templates/{template}/edit', [Admin\WhatsAppTemplateController::class, 'edit'])->name('templates.edit');
            Route::put('templates/{template}', [Admin\WhatsAppTemplateController::class, 'update'])->name('templates.update');
            Route::delete('templates/{template}', [Admin\WhatsAppTemplateController::class, 'destroy'])->middleware('password.confirm')->name('templates.destroy');

            Route::get('messages', [Admin\WhatsAppMessageController::class, 'index'])->name('messages.index');
            Route::post('messages/{message}/retry', [Admin\WhatsAppMessageController::class, 'retry'])->middleware('throttle:30,1')->name('messages.retry');
        });
        Route::get('exhibitors/{exhibitor}/whatsapp', [Admin\ExhibitorWhatsAppController::class, 'edit'])->name('exhibitors.whatsapp.edit');
        Route::put('exhibitors/{exhibitor}/whatsapp', [Admin\ExhibitorWhatsAppController::class, 'update'])->middleware('password.confirm')->name('exhibitors.whatsapp.update');

        // Reports, settings, activity, admin users
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingsController::class, 'update'])->middleware('password.confirm')->name('settings.update');
        Route::get('activity', [Admin\ActivityLogController::class, 'index'])->name('activity.index');
        Route::get('users', [Admin\AdminUserController::class, 'index'])->name('users.index');
        Route::post('users', [Admin\AdminUserController::class, 'store'])->middleware('password.confirm')->name('users.store');
        Route::patch('users/{user}/toggle', [Admin\AdminUserController::class, 'toggle'])->middleware('password.confirm')->name('users.toggle');
        Route::delete('users/{user}', [Admin\AdminUserController::class, 'destroy'])->middleware('password.confirm')->name('users.destroy');
    });
