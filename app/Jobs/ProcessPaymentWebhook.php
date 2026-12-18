<?php

namespace App\Jobs;

use App\DTOs\Payments\WebhookResultDto;
use App\Services\Payments\PaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Applies a verified payment webhook. The provider has already been answered with 200,
 * so failures are retried here with backoff instead of relying on provider redelivery.
 */
class ProcessPaymentWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * Seconds to wait before each retry.
     *
     * @var list<int>
     */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(
        public readonly string $provider,
        public readonly WebhookResultDto $result,
    ) {}

    public function handle(PaymentService $payments): void
    {
        $payments->applyWebhook($this->provider, $this->result);
    }

    /**
     * Every retry failed: the payment stays pending and needs a manual look.
     */
    public function failed(?Throwable $exception): void
    {
        Log::critical('Payment webhook could not be applied after all retries.', [
            'provider' => $this->provider,
            'provider_order_id' => $this->result->providerOrderId,
            'transaction_id' => $this->result->transactionId,
            'error' => $exception?->getMessage(),
        ]);
    }
}
