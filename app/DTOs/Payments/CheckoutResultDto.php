<?php

namespace App\DTOs\Payments;

final readonly class CheckoutResultDto
{
    public function __construct(
        public string $checkoutUrl,
        public string $providerReference,
    ) {}
}
