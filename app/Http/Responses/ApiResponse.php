<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * @template T
 */
final readonly class ApiResponse implements Responsable
{
    /**
     * @param  T  $data
     * @param  array<int|string, mixed>|null  $errors
     */
    private function __construct(
        public int $statusCode,
        public bool $isSuccess,
        public string $message,
        public mixed $data,
        public ?array $errors = null,
    ) {}

    /**
     * @template TData
     *
     * @param  TData  $data
     * @return self<TData>
     */
    public static function success(
        mixed $data = null,
        string $message = 'Operation Successful',
        int $statusCode = Response::HTTP_OK,
    ): self {
        return new self(
            statusCode: $statusCode,
            isSuccess: true,
            message: $message,
            data: $data,
        );
    }

    /**
     * @param  array<int|string, mixed>|null  $errors
     * @return self<null>
     */
    public static function error(
        string $message,
        int $statusCode = Response::HTTP_BAD_REQUEST,
        ?array $errors = null,
    ): self {
        return new self(
            statusCode: $statusCode,
            isSuccess: false,
            message: $message,
            data: null,
            errors: $errors,
        );
    }

    public function toResponse($request): JsonResponse
    {
        return response()->json([
            'statusCode' => $this->statusCode,
            'isSuccess' => $this->isSuccess,
            'message' => $this->message,
            'data' => $this->data,
            'errors' => $this->errors,
        ], $this->statusCode);
    }
}
