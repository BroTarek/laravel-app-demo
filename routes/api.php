<?php

use App\Http\Controllers\Api\HeartbeatController;
use Illuminate\Support\Facades\Route;

// Heartbeat route: GET /api/hello
Route::get('/hello', HeartbeatController::class);

Route::prefix('v1')->group(function () {
    // Public routes
    require __DIR__.'/api/v1/auth.php';

    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {
        require __DIR__.'/api/v1/users.php';
        require __DIR__.'/api/v1/orders.php';
    });
});
