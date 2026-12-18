<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Jobs\ProcessPaymentWebhook;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    /**
     * Receive a payment provider webhook. The provider is taken from the URL, not the default driver.
     *
     * The signature is verified here (invalid ones get 401); the database work is queued so the
     * provider gets a fast 200.
     *
     * @return ApiResponse<null>
     */
    public function __invoke(Request $request, string $provider, PaymentService $payments): ApiResponse
    {
        $result = $payments->verifyWebhook($provider, $request);

        if ($result !== null) {
            ProcessPaymentWebhook::dispatch($provider, $result);
        }

        return ApiResponse::success(message: 'Webhook received.');
    }
}
