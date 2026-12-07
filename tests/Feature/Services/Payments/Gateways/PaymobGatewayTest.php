<?php

namespace Tests\Feature\Services\Payments\Gateways;

use App\DTOs\Payments\CheckoutItemDto;
use App\DTOs\Payments\CheckoutRequestDto;
use App\Exceptions\Payments\InvalidWebhookSignatureException;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Services\Payments\Gateways\PaymobGateway;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsPaymobWebhooks;
use Tests\TestCase;

class PaymobGatewayTest extends TestCase
{
    use BuildsPaymobWebhooks;

    private const string INTENTION_URL = 'https://accept.paymob.com/v1/intention/';

    public function test_create_checkout_sends_intention_and_returns_unified_checkout_url(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::INTENTION_URL => Http::response([
            'id' => 'pi_test_abc',
            'client_secret' => 'egy_csk_test_123',
            'intention_order_id' => 217503754,
        ], 201)]);

        $result = $this->gateway()->createCheckout($this->checkoutRequest());

        $this->assertSame('https://accept.paymob.com/unifiedcheckout/?publicKey=egy_pk_test&clientSecret=egy_csk_test_123', $result->checkoutUrl);
        $this->assertSame('pi_test_abc', $result->providerReference);
        $this->assertSame('217503754', $result->providerOrderId);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === self::INTENTION_URL
            && $request->hasHeader('Authorization', 'Token sk_test')
            && $request['amount'] === 10000
            && $request['currency'] === 'EGP'
            && $request['special_reference'] === 'order-1'
            && $request['payment_methods'] === [4567]
            && $request['items'][0]['amount'] === 10000
            && $request['billing_data']['email'] === 'ali@example.com');
    }

    public function test_create_checkout_throws_502_exception_when_paymob_returns_an_error(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::INTENTION_URL => Http::response(['detail' => 'Invalid token'], 401)]);

        $this->expectException(PaymentGatewayException::class);

        $this->gateway()->createCheckout($this->checkoutRequest());
    }

    public function test_create_checkout_throws_502_exception_when_paymob_is_unreachable(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::INTENTION_URL => Http::failedConnection()]);

        $this->expectException(PaymentGatewayException::class);

        $this->gateway()->createCheckout($this->checkoutRequest());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function incompleteIntentionResponses(): array
    {
        return [
            'missing client secret' => [['id' => 'pi_test_abc', 'intention_order_id' => 217503754]],
            'missing intention id' => [['client_secret' => 'egy_csk_test_123', 'intention_order_id' => 217503754]],
            'missing order id' => [['id' => 'pi_test_abc', 'client_secret' => 'egy_csk_test_123']],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('incompleteIntentionResponses')]
    public function test_create_checkout_throws_502_exception_when_response_is_incomplete(array $body): void
    {
        Http::preventStrayRequests();
        Http::fake([self::INTENTION_URL => Http::response($body, 201)]);

        $this->expectException(PaymentGatewayException::class);

        $this->gateway()->createCheckout($this->checkoutRequest());
    }

    public function test_signature_covers_signed_fields_in_paymob_order(): void
    {
        $obj = $this->paymobTransaction();
        $signedString = '100002026-12-07T10:00:00.000000EGPfalsefalse1920364654567truefalsefalsefalsetruefalse217503754302852false2346MasterCardcardtrue';

        $result = $this->gateway()->handleWebhook($this->webhookRequest($obj, hash_hmac('sha512', $signedString, 'test-hmac-secret')));

        $this->assertNotNull($result);
    }

    public function test_handle_webhook_returns_signed_transaction_details(): void
    {
        $obj = $this->paymobTransaction();

        $result = $this->gateway()->handleWebhook($this->webhookRequest($obj, $this->signPaymobTransaction($obj)));

        $this->assertNotNull($result);
        $this->assertTrue($result->isSuccess);
        $this->assertSame('192036465', $result->transactionId);
        $this->assertSame('217503754', $result->providerOrderId);
        $this->assertSame(10000, $result->amountCents);
        $this->assertSame('EGP', $result->currency);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function unsuccessfulTransactions(): array
    {
        return [
            'declined' => [['success' => false]],
            'still pending' => [['pending' => true]],
            'voided' => [['is_voided' => true]],
            'refunded' => [['is_refunded' => true]],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('unsuccessfulTransactions')]
    public function test_handle_webhook_reports_failure_for_unsettled_transactions(array $overrides): void
    {
        $obj = $this->paymobTransaction($overrides);

        $result = $this->gateway()->handleWebhook($this->webhookRequest($obj, $this->signPaymobTransaction($obj)));

        $this->assertNotNull($result);
        $this->assertFalse($result->isSuccess);
    }

    public function test_handle_webhook_ignores_non_transaction_events(): void
    {
        $request = Request::create('/webhook?hmac=whatever', 'POST', ['type' => 'TOKEN', 'obj' => ['token' => 'abc']]);

        $result = $this->gateway()->handleWebhook($request);

        $this->assertNull($result);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function tamperedSignedFields(): array
    {
        return [
            'amount' => [['amount_cents' => 100]],
            'currency' => [['currency' => 'USD']],
            'order id' => [['order' => ['id' => 999]]],
            'success flag' => [['success' => true, 'pending' => true]],
        ];
    }

    /**
     * @param  array<string, mixed>  $tamper
     */
    #[DataProvider('tamperedSignedFields')]
    public function test_handle_webhook_rejects_tampered_payload(array $tamper): void
    {
        $original = $this->paymobTransaction();
        $signature = $this->signPaymobTransaction($original);

        $this->expectException(InvalidWebhookSignatureException::class);

        $this->gateway()->handleWebhook($this->webhookRequest(array_replace_recursive($original, $tamper), $signature));
    }

    public function test_handle_webhook_rejects_missing_signature(): void
    {
        $this->expectException(InvalidWebhookSignatureException::class);

        $this->gateway()->handleWebhook($this->webhookRequest($this->paymobTransaction(), ''));
    }

    public function test_handle_webhook_rejects_everything_when_secret_is_not_configured(): void
    {
        $obj = $this->paymobTransaction();
        $signatureWithEmptySecret = hash_hmac('sha512', 'anything', '');

        $this->expectException(InvalidWebhookSignatureException::class);

        $this->gateway(['hmac_secret' => ''])->handleWebhook($this->webhookRequest($obj, $signatureWithEmptySecret));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function gateway(array $overrides = []): PaymobGateway
    {
        return new PaymobGateway([
            'secret_key' => 'sk_test',
            'public_key' => 'egy_pk_test',
            'hmac_secret' => $this->paymobHmacSecret,
            'base_url' => 'https://accept.paymob.com',
            'intention_api_url' => self::INTENTION_URL,
            'notification_url' => 'https://api.example.com/api/v1/webhooks/payments/paymob',
            'redirection_url' => 'https://app.example.com/payments/result',
            'integration_ids' => [4567],
            ...$overrides,
        ]);
    }

    private function checkoutRequest(): CheckoutRequestDto
    {
        return new CheckoutRequestDto(
            reference: 'order-1',
            amountCents: 10000,
            currency: 'EGP',
            firstName: 'Ali',
            lastName: 'Hassan',
            email: 'ali@example.com',
            phoneNumber: '+201000000000',
            items: [new CheckoutItemDto(name: 'Order #1', amountCents: 10000, description: 'Order payment')],
        );
    }

    /**
     * @param  array<string, mixed>  $obj
     */
    private function webhookRequest(array $obj, string $hmac): Request
    {
        return Request::create('/webhook?hmac='.$hmac, 'POST', ['type' => 'TRANSACTION', 'obj' => $obj]);
    }
}
