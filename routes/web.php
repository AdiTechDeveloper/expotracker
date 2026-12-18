<?php

use App\Http\Controllers\LeadController;
use App\Http\Middleware\LeadGuard;
use Illuminate\Support\Facades\Route;

Route::middleware(LeadGuard::class)->group(function () {
    Route::get('/', [LeadController::class, 'form']);
    Route::post('/scan', [LeadController::class, 'scan'])->middleware('throttle:20,1');
    Route::post('/submit', [LeadController::class, 'store'])->middleware('throttle:60,1');
    Route::get('/leads', [LeadController::class, 'list']);
});
