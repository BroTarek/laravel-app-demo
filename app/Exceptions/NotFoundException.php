<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

abstract class NotFoundException extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message, Response::HTTP_NOT_FOUND);
    }
}
