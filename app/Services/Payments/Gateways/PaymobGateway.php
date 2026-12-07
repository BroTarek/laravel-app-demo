<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\PaymentGateway;
use App\DTOs\Payments\CheckoutItemDto;
use App\DTOs\Payments\CheckoutRequestDto;
use App\DTOs\Payments\CheckoutResultDto;
use App\DTOs\Payments\WebhookResultDto;
use App\Exceptions\Payments\InvalidWebhookSignatureException;
use App\Exceptions\Payments\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final readonly class PaymobGateway implements PaymentGateway
{
    private const int TIMEOUT_SECONDS = 10;

    private const string TRANSACTION_EVENT = 'TRANSACTION';

    /**
     * The signed fields of a transaction webhook, in the order Paymob concatenates them for the HMAC.
     *
     * @var list<string>
     */
    private const array HMAC_FIELDS = [
        'amount_cents',
        'created_at',
        'currency',
        'error_occured',
        'has_parent_transaction',
        'id',
        'integration_id',
        'is_3d_secure',
        'is_auth',
        'is_capture',
        'is_refunded',
        'is_standalone_payment',
        'is_voided',
        'order.id',
        'owner',
        'pending',
        'source_data.pan',
        'source_data.sub_type',
        'source_data.type',
        'success',
    ];

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private array $config,
    ) {}

    public function createCheckout(CheckoutRequestDto $dto): CheckoutResultDto
    {
        $payload = [
            'amount' => $dto->amountCents,
            'currency' => $dto->currency,
            'payment_methods' => $this->config['integration_ids'],
            'items' => array_map(
                static fn (CheckoutItemDto $item): array => [
                    'name' => $item->name,
                    'amount' => $item->amountCents,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                ],
                $dto->items,
            ),
            'billing_data' => [
                'first_name' => $dto->firstName,
                'last_name' => $dto->lastName,
                'email' => $dto->email,
                'phone_number' => $dto->phoneNumber,
                'apartment' => 'dummy',
                'street' => 'dummy',
                'building' => 'dummy',
                'city' => 'dummy',
                'country' => 'EG',
                'floor' => 'dummy',
                'state' => 'dummy',
            ],
            'special_reference' => $dto->reference,
            'notification_url' => $this->config['notification_url'],
            'redirection_url' => $this->config['redirection_url'],
        ];

        try {
            $response = Http::withHeaders(['Authorization' => 'Token '.$this->config['secret_key']])
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->post((string) $this->config['intention_api_url'], $payload);
        } catch (ConnectionException $e) {
            Log::error('Paymob intention request could not connect.', ['reference' => $dto->reference, 'error' => $e->getMessage()]);

            throw new PaymentGatewayException;
        }

        if ($response->failed()) {
            Log::error('Paymob intention request failed.', [
                'reference' => $dto->reference,
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);

            throw new PaymentGatewayException;
        }

        $clientSecret = $response->json('client_secret');
        $intentionId = $response->json('id');
        $orderId = $response->json('intention_order_id');

        if (! is_string($clientSecret) || $clientSecret === '' || blank($intentionId) || blank($orderId)) {
            Log::error('Paymob intention response is missing required fields.', [
                'reference' => $dto->reference,
                'body' => $response->json(),
            ]);

            throw new PaymentGatewayException;
        }

        $checkoutUrl = rtrim((string) $this->config['base_url'], '/')
            .'/unifiedcheckout/?'.http_build_query([
                'publicKey' => $this->config['public_key'],
                'clientSecret' => $clientSecret,
            ]);

        return new CheckoutResultDto(
            checkoutUrl: $checkoutUrl,
            providerReference: (string) $intentionId,
            providerOrderId: (string) $orderId,
        );
    }

    public function handleWebhook(Request $request): ?WebhookResultDto
    {
        if ($request->input('type') !== self::TRANSACTION_EVENT) {
            return null;
        }

        $obj = $request->input('obj');

        if (! is_array($obj) || ! $this->isValidHmac($obj, (string) $request->query('hmac', ''))) {
            throw new InvalidWebhookSignatureException;
        }

        $isSuccess = data_get($obj, 'success') === true
            && data_get($obj, 'pending') !== true
            && data_get($obj, 'is_voided') !== true
            && data_get($obj, 'is_refunded') !== true;

        return new WebhookResultDto(
            isSuccess: $isSuccess,
            transactionId: (string) data_get($obj, 'id'),
            providerOrderId: (string) data_get($obj, 'order.id'),
            amountCents: (int) data_get($obj, 'amount_cents'),
            currency: (string) data_get($obj, 'currency'),
        );
    }

    /**
     * @param  array<string, mixed>  $obj
     */
    private function isValidHmac(array $obj, string $receivedHmac): bool
    {
        $secret = (string) ($this->config['hmac_secret'] ?? '');

        if ($receivedHmac === '' || $secret === '') {
            return false;
        }

        $concatenated = implode('', array_map(
            fn (string $field): string => $this->stringify(data_get($obj, $field)),
            self::HMAC_FIELDS,
        ));

        return hash_equals(hash_hmac('sha512', $concatenated, $secret), $receivedHmac);
    }

    private function stringify(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => '',
        };
    }
}
