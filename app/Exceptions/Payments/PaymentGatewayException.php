<?php

namespace App\Exceptions\Payments;

use App\Exceptions\DomainException;
use Symfony\Component\HttpFoundation\Response;

class PaymentGatewayException extends DomainException
{
    public function __construct(string $message = 'Payment provider is unavailable. Please try again later.')
    {
        parent::__construct($message, Response::HTTP_BAD_GATEWAY);
    }
}
