<?php

use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\SecurityController;
use App\Http\Controllers\CardImageController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadFollowupController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\VoiceNoteController;
use App\Http\Controllers\Webhooks\WhatsAppWebhookController;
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

        // Shared lead actions (authorized by LeadPolicy; exhibitors only reach their own leads).
        Route::post('/leads/{lead}/followups', [LeadFollowupController::class, 'store'])->name('leads.followups.store');
        Route::get('/leads/{lead}/card-image', CardImageController::class)->name('leads.card-image');
        Route::post('/leads/{lead}/voice-notes', [VoiceNoteController::class, 'store'])->middleware('throttle:uploads')->name('voice-notes.store');
        Route::get('/exports/{export}/download', [ExportController::class, 'download'])->name('exports.download');
        Route::get('/voice-notes/{voiceNote}/stream', [VoiceNoteController::class, 'stream'])->name('voice-notes.stream');
        Route::delete('/voice-notes/{voiceNote}', [VoiceNoteController::class, 'destroy'])->middleware('password.confirm')->name('voice-notes.destroy');

        // Private media (logos, banners), authorized per request.
        Route::get('/media/exhibitors/{exhibitor}/logo', [MediaController::class, 'exhibitorLogo'])->name('media.exhibitor-logo');
        Route::get('/media/events/{event}/{kind}', [MediaController::class, 'eventImage'])->whereIn('kind', ['logo', 'banner'])->name('media.event-image');
    });
});

// WhatsApp (Meta Cloud API) delivery-status webhook: public, CSRF-exempt, HMAC-verified.
Route::match(['get', 'post'], '/webhooks/whatsapp/{account:uuid}', WhatsAppWebhookController::class)
    ->middleware('throttle:webhooks')->name('webhooks.whatsapp');

require __DIR__.'/admin.php';
require __DIR__.'/exhibitor.php';
