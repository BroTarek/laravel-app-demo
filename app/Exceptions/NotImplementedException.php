<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class NotImplementedException extends DomainException
{
    public function __construct(string $message = 'This endpoint is not implemented yet.')
    {
        parent::__construct($message, Response::HTTP_NOT_IMPLEMENTED);
    }
}
