<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class UnauthorizedException extends DomainException
{
    public function __construct(string $message = 'Invalid Email or Password')
    {
        parent::__construct($message, Response::HTTP_UNAUTHORIZED);
    }
}
