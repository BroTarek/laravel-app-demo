<?php

use App\Http\Controllers\Api\HeartbeatController;
use Illuminate\Support\Facades\Route;

// Heartbeat route: GET /api/hello
Route::get('/hello', HeartbeatController::class)
    ->middleware('throttle:api');

Route::prefix('v1')->group(function () {
    // Public routes (stricter limit)
    Route::middleware('throttle:auth')->group(function () {
        require __DIR__.'/api/v1/auth.php';
    });

    // Authenticated routes
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        require __DIR__.'/api/v1/users.php';
        require __DIR__.'/api/v1/orders.php';
    });

    // Provider webhooks (signature-verified, no auth or throttle)
    require __DIR__.'/api/v1/webhooks.php';
});
