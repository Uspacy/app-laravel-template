<?php

use App\Http\Controllers\IntegrationConnectionController;
use App\Http\Controllers\PortalController;
use App\Http\Middleware\ResolvePortalMiddleware;
use App\Integrations\Tldv\Http\Controllers\TldvWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('/portals')->group(function () {
    Route::post('/install', [PortalController::class, 'install']);
    Route::delete('/uninstall', [PortalController::class, 'uninstall']);
});

Route::prefix('/connections')->middleware(ResolvePortalMiddleware::class)->group(function () {
    Route::get('/', [IntegrationConnectionController::class, 'index']);
    Route::post('/', [IntegrationConnectionController::class, 'store']);
    Route::get('/{connection}', [IntegrationConnectionController::class, 'show']);
    Route::patch('/{connection}', [IntegrationConnectionController::class, 'update']);
    Route::delete('/{connection}', [IntegrationConnectionController::class, 'destroy']);
});

Route::post('/webhooks/{webhookSubscription}', [TldvWebhookController::class, 'handle'])->name('webhooks');
