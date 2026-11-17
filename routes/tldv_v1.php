<?php

use App\Http\Controllers\IntegrationConnectionController;
use App\Http\Controllers\PortalController;
use App\Http\Middleware\ResolvePortalMiddleware;
use App\Integrations\Tldv\Http\Controllers\TldvWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('/portals')->controller(PortalController::class)->group(function () {
    Route::post('/install', 'install');
    Route::delete('/uninstall', 'uninstall');
    Route::get('/me', 'me')->middleware(ResolvePortalMiddleware::class);
});

Route::prefix('/connections')
    ->middleware(ResolvePortalMiddleware::class)
    ->controller(IntegrationConnectionController::class)
    ->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{connection}', 'show');
        Route::patch('/{connection}', 'update');
        Route::delete('/{connection}', 'destroy');
    });

Route::post('/webhooks/{webhookSubscription}', [TldvWebhookController::class, 'handle'])->name('webhooks');
