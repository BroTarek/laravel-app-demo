<?php

namespace App\DTOs\Payments;

final readonly class WebhookResultDto
{
    public function __construct(
        public bool $isValid,
        public bool $isSuccess,
        public ?int $bookingId,
        public string $transactionId = '',
        public string $providerReference = '',
    ) {}
}
