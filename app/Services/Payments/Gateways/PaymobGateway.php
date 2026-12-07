<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\PaymentGateway;
use App\DTOs\Payments\CheckoutItemDto;
use App\DTOs\Payments\CheckoutRequestDto;
use App\DTOs\Payments\CheckoutResultDto;
use App\DTOs\Payments\WebhookResultDto;
use App\Exceptions\BadRequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

final readonly class PaymobGateway implements PaymentGateway
{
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
            'special_reference' => (string) $dto->bookingId,
            'notification_url' => $this->config['notification_url'],
            'redirection_url' => $this->config['redirection_url'],
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Token '.$this->config['secret_key'],
        ])->acceptJson()->post((string) $this->config['intention_api_url'], $payload);

        if ($response->failed()) {
            throw new BadRequestException('Failed to create Paymob payment intention.');
        }

        $clientSecret = (string) $response->json('client_secret');
        $intentionId = (string) $response->json('id');

        $checkoutUrl = rtrim((string) $this->config['base_url'], '/')
            .'/unifiedcheckout/?'.http_build_query([
                'publicKey' => $this->config['public_key'],
                'clientSecret' => $clientSecret,
            ]);

        return new CheckoutResultDto(
            checkoutUrl: $checkoutUrl,
            providerReference: $intentionId,
        );
    }

    public function handleWebhook(Request $request): WebhookResultDto
    {
        /** @var array<string, mixed> $obj */
        $obj = $request->input('obj', []);
        $receivedHmac = (string) $request->query('hmac', '');

        if (! $this->isValidHmac($obj, $receivedHmac)) {
            return new WebhookResultDto(
                isValid: false,
                isSuccess: false,
                bookingId: null,
            );
        }

        $specialReference = data_get($obj, 'order.merchant_order_id')
            ?? data_get($obj, 'special_reference');

        return new WebhookResultDto(
            isValid: true,
            isSuccess: (bool) data_get($obj, 'success', false),
            bookingId: is_numeric($specialReference) ? (int) $specialReference : null,
            transactionId: (string) data_get($obj, 'id', ''),
            providerReference: (string) data_get($obj, 'intention', ''),
        );
    }

    /**
     * @param  array<string, mixed>  $obj
     */
    private function isValidHmac(array $obj, string $receivedHmac): bool
    {
        if ($receivedHmac === '' || empty($this->config['hmac_secret'])) {
            return false;
        }

        $fields = [
            data_get($obj, 'amount_cents'),
            data_get($obj, 'created_at'),
            data_get($obj, 'currency'),
            $this->boolToString(data_get($obj, 'error_occured')),
            $this->boolToString(data_get($obj, 'has_parent_transaction')),
            data_get($obj, 'id'),
            data_get($obj, 'integration_id'),
            $this->boolToString(data_get($obj, 'is_3d_secure')),
            $this->boolToString(data_get($obj, 'is_auth')),
            $this->boolToString(data_get($obj, 'is_capture')),
            $this->boolToString(data_get($obj, 'is_refunded')),
            $this->boolToString(data_get($obj, 'is_standalone_payment')),
            $this->boolToString(data_get($obj, 'is_voided')),
            data_get($obj, 'order.id'),
            data_get($obj, 'owner'),
            $this->boolToString(data_get($obj, 'pending')),
            data_get($obj, 'source_data.pan'),
            data_get($obj, 'source_data.sub_type'),
            data_get($obj, 'source_data.type'),
            $this->boolToString(data_get($obj, 'success')),
        ];

        $concatenated = implode('', array_map(static fn (mixed $v): string => (string) $v, $fields));
        $calculated = hash_hmac('sha512', $concatenated, (string) $this->config['hmac_secret']);

        return hash_equals($calculated, $receivedHmac);
    }

    private function boolToString(mixed $value): string
    {
        return $value ? 'true' : 'false';
    }
}
