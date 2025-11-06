<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public API endpoints (future)
    Route::get('/status/{token}', [App\Http\Controllers\Api\StatusController::class, 'show']);
    
    // Webhook endpoints
    Route::post('/webhook/whatsapp', [App\Http\Controllers\Api\WebhookController::class, 'whatsapp']);
});
