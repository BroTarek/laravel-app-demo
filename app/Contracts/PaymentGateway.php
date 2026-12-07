<?php

namespace App\Contracts;

use App\DTOs\Payments\CheckoutRequestDto;
use App\DTOs\Payments\CheckoutResultDto;
use App\DTOs\Payments\WebhookResultDto;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function createCheckout(CheckoutRequestDto $dto): CheckoutResultDto;

    public function handleWebhook(Request $request): WebhookResultDto;
}
