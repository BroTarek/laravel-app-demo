<?php

namespace App\Exceptions;

use App\Http\Responses\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class DomainException extends Exception
{
    /**
     * @param  array<int|string, mixed>|null  $errors
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?array $errors = null,
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        return ApiResponse::error(
            message: $this->getMessage(),
            statusCode: $this->statusCode,
            errors: $this->errors,
        )->toResponse($request);
    }
}
