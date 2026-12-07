<?php

use App\Http\Controllers\Api\V1\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

// Provider callbacks: no auth (verified by signature) and no throttle (providers retry in bursts).
Route::post('webhooks/payments/{provider}', PaymentWebhookController::class)
    ->whereIn('provider', ['paymob'])
    ->name('webhooks.payments');
