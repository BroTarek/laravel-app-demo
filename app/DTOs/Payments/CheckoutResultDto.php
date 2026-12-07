<?php

namespace App\DTOs\Payments;

final readonly class CheckoutResultDto
{
    /**
     * @param  string  $providerReference  The provider's checkout/intention ID.
     * @param  string  $providerOrderId  The provider's order ID; webhooks are matched on this signed value.
     */
    public function __construct(
        public string $checkoutUrl,
        public string $providerReference,
        public string $providerOrderId,
    ) {}
}
