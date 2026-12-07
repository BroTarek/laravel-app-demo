<?php

namespace Tests\Feature\Services\Payments;

use App\DTOs\Payments\CheckoutItemDto;
use App\DTOs\Payments\CheckoutRequestDto;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string INTENTION_URL = 'https://accept.paymob.com/v1/intention/';

    public function test_checkout_records_pending_payment_with_provider_references(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::INTENTION_URL => Http::response([
            'id' => 'pi_test_abc',
            'client_secret' => 'egy_csk_test_123',
            'intention_order_id' => 217503754,
        ], 201)]);

        $result = app(PaymentService::class)->checkout($this->checkoutRequest());

        $this->assertSame('pi_test_abc', $result->providerReference);
        $this->assertDatabaseHas('payments', [
            'provider' => 'paymob',
            'reference' => 'order-1',
            'provider_reference' => 'pi_test_abc',
            'provider_order_id' => '217503754',
            'amount_cents' => 10000,
            'currency' => 'EGP',
            'status' => PaymentStatus::Pending->value,
        ]);
    }

    public function test_checkout_records_nothing_when_provider_fails(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::INTENTION_URL => Http::response(['detail' => 'Server error'], 500)]);

        try {
            app(PaymentService::class)->checkout($this->checkoutRequest());
            $this->fail('Expected PaymentGatewayException.');
        } catch (PaymentGatewayException) {
            $this->assertDatabaseCount('payments', 0);
        }
    }

    private function checkoutRequest(): CheckoutRequestDto
    {
        return new CheckoutRequestDto(
            reference: 'order-1',
            amountCents: 10000,
            currency: 'egp',
            firstName: 'Ali',
            lastName: 'Hassan',
            email: 'ali@example.com',
            phoneNumber: '+201000000000',
            items: [new CheckoutItemDto(name: 'Order #1', amountCents: 10000, description: 'Order payment')],
        );
    }
}
