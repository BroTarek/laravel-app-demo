<?php

namespace App\Services\Payments\Gateways;

use Illuminate\Support\Facades\Config;

final readonly class PaymobConfig
{
    /**
     * @param  list<int>  $integrationIds
     */
    public function __construct(
        public string $secretKey,
        public string $publicKey,
        public string $hmacSecret,
        public string $baseUrl,
        public string $intentionApiUrl,
        public string $notificationUrl,
        public string $redirectionUrl,
        public array $integrationIds,
    ) {}

    /**
     * Build from `config/services.php`, failing fast if a value has the wrong type.
     */
    public static function fromConfig(): self
    {
        return new self(
            secretKey: Config::string('services.paymob.secret_key'),
            publicKey: Config::string('services.paymob.public_key'),
            hmacSecret: Config::string('services.paymob.hmac_secret'),
            baseUrl: Config::string('services.paymob.base_url'),
            intentionApiUrl: Config::string('services.paymob.intention_api_url'),
            notificationUrl: Config::string('services.paymob.notification_url'),
            redirectionUrl: Config::string('services.paymob.redirection_url'),
            integrationIds: array_values(array_filter(Config::array('services.paymob.integration_ids'), is_int(...))),
        );
    }
}
