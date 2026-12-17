<?php

namespace Tests\Support;

trait BuildsPaymobWebhooks
{
    protected string $paymobHmacSecret = 'test-hmac-secret';

    /**
     * A Paymob transaction `obj` with fixed values. Override any field with dot-free nested arrays.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<mixed>
     */
    protected function paymobTransaction(array $overrides = []): array
    {
        return array_replace_recursive([
            'id' => 192036465,
            'pending' => false,
            'amount_cents' => 10000,
            'success' => true,
            'is_auth' => false,
            'is_capture' => false,
            'is_standalone_payment' => true,
            'is_voided' => false,
            'is_refunded' => false,
            'is_3d_secure' => true,
            'integration_id' => 4567,
            'has_parent_transaction' => false,
            'error_occured' => false,
            'created_at' => '2026-12-07T10:00:00.000000',
            'currency' => 'EGP',
            'owner' => 302852,
            'order' => ['id' => 217503754, 'merchant_order_id' => 'order-1'],
            'source_data' => ['pan' => '2346', 'sub_type' => 'MasterCard', 'type' => 'card'],
        ], $overrides);
    }

    /**
     * Sign a transaction the way Paymob does: HMAC-SHA512 over the signed fields in a fixed order.
     *
     * @param  array<mixed>  $obj
     */
    protected function signPaymobTransaction(array $obj): string
    {
        $fields = [
            'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction', 'id',
            'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded', 'is_standalone_payment',
            'is_voided', 'order.id', 'owner', 'pending', 'source_data.pan', 'source_data.sub_type',
            'source_data.type', 'success',
        ];

        $concatenated = '';

        foreach ($fields as $field) {
            $value = data_get($obj, $field);
            $concatenated .= match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                is_scalar($value) => (string) $value,
                default => '',
            };
        }

        return hash_hmac('sha512', $concatenated, $this->paymobHmacSecret);
    }
}
