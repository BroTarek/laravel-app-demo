<?php

namespace App\Contracts;

use App\DTOs\Payments\CheckoutRequestDto;
use App\DTOs\Payments\CheckoutResultDto;
use App\DTOs\Payments\WebhookResultDto;
use App\Exceptions\Payments\InvalidWebhookSignatureException;
use App\Exceptions\Payments\PaymentGatewayException;
use Illuminate\Http\Request;

interface PaymentGateway
{
    /**
     * @throws PaymentGatewayException When the provider fails or returns an unusable response.
     */
    public function createCheckout(CheckoutRequestDto $dto): CheckoutResultDto;

    /**
     * Verify and parse a webhook. Returns null for event types that need no action.
     *
     * @throws InvalidWebhookSignatureException When the signature is missing or does not match.
     */
    public function handleWebhook(Request $request): ?WebhookResultDto;
}
