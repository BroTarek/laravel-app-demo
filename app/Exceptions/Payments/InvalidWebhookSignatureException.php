<?php

namespace App\Exceptions\Payments;

use App\Exceptions\DomainException;
use Symfony\Component\HttpFoundation\Response;

class InvalidWebhookSignatureException extends DomainException
{
    public function __construct(string $message = 'Invalid webhook signature.')
    {
        parent::__construct($message, Response::HTTP_UNAUTHORIZED);
    }
}
