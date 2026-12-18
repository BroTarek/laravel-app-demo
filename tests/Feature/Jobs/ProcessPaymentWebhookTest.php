<?php

namespace Tests\Feature\Jobs;

use App\DTOs\Payments\WebhookResultDto;
use App\Enums\PaymentStatus;
use App\Jobs\ProcessPaymentWebhook;
use App\Models\Payment\Payment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class ProcessPaymentWebhookTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_marks_the_matching_payment_paid(): void
    {
        $payment = Payment::factory()->create(['provider_order_id' => '217503754', 'amount_cents' => 10000, 'currency' => 'EGP']);

        ProcessPaymentWebhook::dispatchSync('paymob', $this->verifiedResult());

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('192036465', $payment->provider_transaction_id);
    }

    public function test_survives_serialization_for_the_queue(): void
    {
        $job = new ProcessPaymentWebhook('paymob', $this->verifiedResult());

        $restored = unserialize(serialize($job));

        $this->assertInstanceOf(ProcessPaymentWebhook::class, $restored);
        $this->assertSame('paymob', $restored->provider);
        $this->assertEquals($this->verifiedResult(), $restored->result);
    }

    public function test_logs_critical_when_all_retries_fail(): void
    {
        $job = new ProcessPaymentWebhook('paymob', $this->verifiedResult());
        Log::shouldReceive('critical')->once()->with('Payment webhook could not be applied after all retries.', [
            'provider' => 'paymob',
            'provider_order_id' => '217503754',
            'transaction_id' => '192036465',
            'error' => 'Deadlock found',
        ]);

        $job->failed(new RuntimeException('Deadlock found'));
    }

    private function verifiedResult(): WebhookResultDto
    {
        return new WebhookResultDto(
            isSuccess: true,
            transactionId: '192036465',
            providerOrderId: '217503754',
            amountCents: 10000,
            currency: 'EGP',
        );
    }
}
