<?php

namespace App\DTOs\Payments;

final readonly class CheckoutRequestDto
{
    /**
     * @param  list<CheckoutItemDto>  $items
     */
    public function __construct(
        public int $bookingId,
        public int $amountCents,
        public string $currency,
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $phoneNumber,
        public array $items,
    ) {}
}
