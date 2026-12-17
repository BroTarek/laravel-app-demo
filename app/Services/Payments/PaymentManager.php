<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Services\Payments\Gateways\PaymobConfig;
use App\Services\Payments\Gateways\PaymobGateway;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Manager;

/**
 * @method PaymentGateway driver(?string $driver = null)
 */
final class PaymentManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return Config::string('services.payment.default', 'paymob');
    }

    public function createPaymobDriver(): PaymentGateway
    {
        return new PaymobGateway(PaymobConfig::fromConfig());
    }

    // Adding Stripe later is just one new method + StripeGateway implementing PaymentGateway:
    // public function createStripeDriver(): PaymentGateway
    // {
    //     return new StripeGateway(StripeConfig::fromConfig());
    // }
}
