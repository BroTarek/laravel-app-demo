<?php

namespace App\DTOs\Payments;

final readonly class CheckoutItemDto
{
    public function __construct(
        public string $name,
        public int $amountCents,
        public string $description,
        public int $quantity = 1,
    ) {}
}
