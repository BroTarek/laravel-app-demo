<?php

namespace App\Services\Payments;

use App\DTOs\Payments\CheckoutRequestDto;
use App\DTOs\Payments\CheckoutResultDto;
use App\DTOs\Payments\WebhookResultDto;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\InvalidWebhookSignatureException;
use App\Models\Payment\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final readonly class PaymentService
{
    public function __construct(
        private PaymentManager $payments,
    ) {}

    /**
     * Create a checkout with the provider and record the pending payment.
     */
    public function checkout(CheckoutRequestDto $dto, ?string $provider = null): CheckoutResultDto
    {
        $provider ??= $this->payments->getDefaultDriver();

        $result = $this->payments->driver($provider)->createCheckout($dto);

        Payment::query()->create([
            'provider' => $provider,
            'reference' => $dto->reference,
            'provider_reference' => $result->providerReference,
            'provider_order_id' => $result->providerOrderId,
            'amount_cents' => $dto->amountCents,
            'currency' => strtoupper($dto->currency),
            'status' => PaymentStatus::Pending,
        ]);

        return $result;
    }

    /**
     * Verify a provider webhook's signature and parse it. Runs inside the webhook request so
     * forged deliveries are rejected immediately. Returns null for events that need no action.
     *
     * @throws InvalidWebhookSignatureException
     */
    public function verifyWebhook(string $provider, Request $request): ?WebhookResultDto
    {
        return $this->payments->driver($provider)->handleWebhook($request);
    }

    /**
     * Mark the matching payment as paid when a verified webhook qualifies. Runs in a queued job.
     *
     * Safe to call repeatedly with the same webhook: providers retry deliveries and jobs retry on failure.
     */
    public function applyWebhook(string $provider, WebhookResultDto $result): void
    {
        DB::transaction(function () use ($provider, $result): void {
            $payment = Payment::query()
                ->where('provider', $provider)
                ->where('provider_order_id', $result->providerOrderId)
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                Log::warning('Payment webhook for an unknown order.', $this->context($provider, $result));

                return;
            }

            if ($payment->status === PaymentStatus::Paid) {
                return;
            }

            if (! $result->isSuccess) {
                Log::info('Payment webhook reported an unsuccessful transaction.', $this->context($provider, $result));

                return;
            }

            if ($result->amountCents !== $payment->amount_cents || strtoupper($result->currency) !== $payment->currency) {
                Log::critical('Payment webhook amount or currency does not match the payment.', [
                    ...$this->context($provider, $result),
                    'expected_amount_cents' => $payment->amount_cents,
                    'expected_currency' => $payment->currency,
                ]);

                return;
            }

            $payment->update([
                'status' => PaymentStatus::Paid,
                'provider_transaction_id' => $result->transactionId,
                'paid_at' => now(),
            ]);
        });
    }

    /**
     * @return array<string, string|int>
     */
    private function context(string $provider, WebhookResultDto $result): array
    {
        return [
            'provider' => $provider,
            'provider_order_id' => $result->providerOrderId,
            'transaction_id' => $result->transactionId,
            'amount_cents' => $result->amountCents,
            'currency' => $result->currency,
        ];
    }
}
