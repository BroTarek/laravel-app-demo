<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    /**
     * Receive a payment provider webhook. The provider is taken from the URL, not the default driver.
     *
     * @return ApiResponse<null>
     */
    public function __invoke(Request $request, string $provider, PaymentService $payments): ApiResponse
    {
        $payments->handleWebhook($provider, $request);

        return ApiResponse::success(message: 'Webhook received.');
    }
}
