<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\PaymentStatus;
use App\Jobs\ProcessPaymentWebhook;
use App\Models\Payment\Payment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\BuildsPaymobWebhooks;
use Tests\TestCase;

class PaymentWebhookControllerTest extends TestCase
{
    use BuildsPaymobWebhooks;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.paymob.hmac_secret', $this->paymobHmacSecret);
    }

    public function test_successful_transaction_marks_payment_paid(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $payment = Payment::factory()->create(['provider_order_id' => '217503754', 'amount_cents' => 10000, 'currency' => 'EGP']);

        $response = $this->sendPaymobWebhook($this->paymobTransaction());

        $response->assertOk()->assertJsonPath('isSuccess', true);
        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('192036465', $payment->provider_transaction_id);
        $this->assertSame('2026-12-07 10:00:00', $payment->paid_at?->toDateTimeString());
    }

    public function test_repeated_delivery_does_not_change_a_paid_payment(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $payment = Payment::factory()->create(['provider_order_id' => '217503754']);
        $this->sendPaymobWebhook($this->paymobTransaction());
        $this->travelTo('2026-12-07 11:00:00');

        $response = $this->sendPaymobWebhook($this->paymobTransaction(['id' => 192036999]));

        $response->assertOk();
        $payment->refresh();
        $this->assertSame('192036465', $payment->provider_transaction_id);
        $this->assertSame('2026-12-07 10:00:00', $payment->paid_at?->toDateTimeString());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function transactionsThatMustNotMarkPaid(): array
    {
        return [
            'amount differs from payment' => [['amount_cents' => 5000]],
            'currency differs from payment' => [['currency' => 'USD']],
            'transaction declined' => [['success' => false]],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('transactionsThatMustNotMarkPaid')]
    public function test_signed_transaction_that_does_not_qualify_leaves_payment_pending(array $overrides): void
    {
        $payment = Payment::factory()->create(['provider_order_id' => '217503754', 'amount_cents' => 10000, 'currency' => 'EGP']);

        $response = $this->sendPaymobWebhook($this->paymobTransaction($overrides));

        $response->assertOk();
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_returns_401_and_leaves_payment_pending_when_signature_is_invalid(): void
    {
        $payment = Payment::factory()->create(['provider_order_id' => '217503754']);

        $response = $this->postJson(route('webhooks.payments', ['provider' => 'paymob', 'hmac' => 'forged']), [
            'type' => 'TRANSACTION',
            'obj' => $this->paymobTransaction(),
        ]);

        $response->assertUnauthorized()->assertJsonPath('message', 'Invalid webhook signature.');
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_tampered_merchant_reference_cannot_redirect_payment_to_another_order(): void
    {
        $paidFor = Payment::factory()->create(['provider_order_id' => '217503754', 'reference' => 'order-1']);
        $target = Payment::factory()->create(['provider_order_id' => '300000001', 'reference' => 'order-2']);
        $obj = $this->paymobTransaction();
        $signature = $this->signPaymobTransaction($obj);
        $tampered = array_replace_recursive($obj, ['order' => ['merchant_order_id' => 'order-2']]);

        $response = $this->postJson(route('webhooks.payments', ['provider' => 'paymob', 'hmac' => $signature]), [
            'type' => 'TRANSACTION',
            'obj' => $tampered,
        ]);

        $response->assertOk();
        $this->assertSame(PaymentStatus::Paid, $paidFor->refresh()->status);
        $this->assertSame(PaymentStatus::Pending, $target->refresh()->status);
    }

    public function test_acknowledges_webhook_for_unknown_order_without_changes(): void
    {
        $payment = Payment::factory()->create(['provider_order_id' => '111111111']);

        $response = $this->sendPaymobWebhook($this->paymobTransaction());

        $response->assertOk();
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_acknowledges_non_transaction_events_without_verifying(): void
    {
        $response = $this->postJson(route('webhooks.payments', ['provider' => 'paymob']), [
            'type' => 'TOKEN',
            'obj' => ['token' => 'abc'],
        ]);

        $response->assertOk();
    }

    public function test_returns_404_for_unknown_provider(): void
    {
        $response = $this->postJson('/api/v1/webhooks/payments/unknown', ['type' => 'TRANSACTION']);

        $response->assertNotFound();
    }

    public function test_verified_webhook_is_queued_and_answered_before_processing(): void
    {
        Queue::fake([ProcessPaymentWebhook::class]);
        $payment = Payment::factory()->create(['provider_order_id' => '217503754']);

        $response = $this->sendPaymobWebhook($this->paymobTransaction());

        $response->assertOk();
        Queue::assertPushed(ProcessPaymentWebhook::class, fn (ProcessPaymentWebhook $job): bool => $job->provider === 'paymob'
            && $job->result->providerOrderId === '217503754'
            && $job->result->transactionId === '192036465'
            && $job->result->amountCents === 10000);
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_payment_is_updated_by_the_worker_not_during_the_request(): void
    {
        config()->set('queue.default', 'database');
        $payment = Payment::factory()->create(['provider_order_id' => '217503754']);

        $response = $this->sendPaymobWebhook($this->paymobTransaction());

        $response->assertOk();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);

        $exitCode = Artisan::call('queue:work', ['--once' => true, '--queue' => 'default']);

        $this->assertSame(0, $exitCode);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);
    }

    public function test_invalid_signature_queues_nothing(): void
    {
        Queue::fake([ProcessPaymentWebhook::class]);

        $response = $this->postJson(route('webhooks.payments', ['provider' => 'paymob', 'hmac' => 'forged']), [
            'type' => 'TRANSACTION',
            'obj' => $this->paymobTransaction(),
        ]);

        $response->assertUnauthorized();
        Queue::assertNotPushed(ProcessPaymentWebhook::class);
    }

    public function test_non_transaction_event_queues_nothing(): void
    {
        Queue::fake([ProcessPaymentWebhook::class]);

        $response = $this->postJson(route('webhooks.payments', ['provider' => 'paymob']), [
            'type' => 'TOKEN',
            'obj' => ['token' => 'abc'],
        ]);

        $response->assertOk();
        Queue::assertNotPushed(ProcessPaymentWebhook::class);
    }

    /**
     * @param  array<mixed>  $obj
     * @return TestResponse<Response>
     */
    private function sendPaymobWebhook(array $obj): TestResponse
    {
        return $this->postJson(
            route('webhooks.payments', ['provider' => 'paymob', 'hmac' => $this->signPaymobTransaction($obj)]),
            ['type' => 'TRANSACTION', 'obj' => $obj],
        );
    }
}
