<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Services\Payments\Gateways\PaymobGateway;
use Illuminate\Support\Manager;

/**
 * @method PaymentGateway driver(?string $driver = null)
 */
final class PaymentManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return (string) $this->config->get('services.payment.default', 'paymob');
    }

    public function createPaymobDriver(): PaymentGateway
    {
        /** @var array<string, mixed> $config */
        $config = $this->config->get('services.paymob', []);

        return new PaymobGateway($config);
    }

    // Adding Stripe later is just one new method + StripeGateway implementing PaymentGateway:
    // public function createStripeDriver(): PaymentGateway
    // {
    //     return new StripeGateway($this->config->get('services.stripe', []));
    // }
}
