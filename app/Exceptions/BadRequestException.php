<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class BadRequestException extends DomainException
{
    /**
     * @param  array<int|string, mixed>|null  $errors
     */
    public function __construct(string $message, ?array $errors = null)
    {
        parent::__construct($message, Response::HTTP_BAD_REQUEST, $errors);
    }
}
