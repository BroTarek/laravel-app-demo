<?php

namespace App\DTOs\Payments;

/**
 * A verified payment webhook. Every field comes from the signed part of the payload.
 */
final readonly class WebhookResultDto
{
    public function __construct(
        public bool $isSuccess,
        public string $transactionId,
        public string $providerOrderId,
        public int $amountCents,
        public string $currency,
    ) {}
}
