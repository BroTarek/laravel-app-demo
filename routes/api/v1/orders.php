<?php

use App\Http\Controllers\Api\V1\OrderController;
use Illuminate\Support\Facades\Route;

// Registers index, store, show, update, destroy automatically
Route::apiResource('orders', OrderController::class);

// Reference pattern: group custom endpoints under one controller.
// TODO: re-enable once OrderController implements cancel() and refund().
// Route::controller(OrderController::class)->prefix('orders')->group(function () {
//     Route::post('/{order}/cancel', 'cancel');
//     Route::post('/{order}/refund', 'refund');
// });
