<?php

namespace App\DTOs\Payments;

final readonly class CheckoutRequestDto
{
    /**
     * @param  string  $reference  Merchant reference for this payment attempt (sent to the provider, must be unique per attempt).
     * @param  list<CheckoutItemDto>  $items
     */
    public function __construct(
        public string $reference,
        public int $amountCents,
        public string $currency,
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $phoneNumber,
        public array $items,
    ) {}
}
