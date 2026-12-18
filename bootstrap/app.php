<?php

use App\Exceptions\DomainException;
use App\Http\Middleware\AssignRequestId;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First, so every log line and error for the request carries the ID.
        $middleware->prepend(AssignRequestId::class);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Report unhandled exceptions to Sentry (no-op while SENTRY_LARAVEL_DSN is empty).
        Integration::handles($exceptions);

        // Expected client errors (4xx domain exceptions) are not incidents: keep them out of
        // Sentry and the logs. 5xx domain exceptions, e.g. a payment provider outage, are reported.
        $exceptions->dontReportWhen(
            fn (Throwable $e): bool => $e instanceof DomainException && $e->statusCode < Response::HTTP_INTERNAL_SERVER_ERROR
        );

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool => $request->is('api/*') || $request->expectsJson()
        );

        // 422 Validation Errors
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(
                message: 'Validation failed.',
                statusCode: Response::HTTP_UNPROCESSABLE_ENTITY,
                errors: $e->errors(),
            )->toResponse($request);
        });

        // 401 Unauthenticated
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(
                message: 'Unauthenticated.',
                statusCode: Response::HTTP_UNAUTHORIZED,
            )->toResponse($request);
        });

        // 403 Forbidden (AuthorizationException is automatically converted to this)
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(
                message: $e->getMessage() ?: 'Forbidden.',
                statusCode: Response::HTTP_FORBIDDEN,
            )->toResponse($request);
        });

        // 404 Not Found (ModelNotFoundException is automatically converted to this)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(
                message: 'Resource not found.',
                statusCode: Response::HTTP_NOT_FOUND,
            )->toResponse($request);
        });

        // Other HTTP exceptions (e.g., 405 Method Not Allowed, 429 Too Many Requests)
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(
                message: $e->getMessage() ?: Response::$statusTexts[$e->getStatusCode()] ?? 'HTTP error.',
                statusCode: $e->getStatusCode(),
            )->toResponse($request);
        });

        // 500 Fallback for unexpected errors
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            // Already carries a complete response (e.g. custom rate-limit responses).
            if ($e instanceof HttpResponseException) {
                return $e->getResponse();
            }

            $message = config('app.debug')
                ? $e->getMessage()
                : 'An unexpected error occurred on the server.';

            return ApiResponse::error(
                message: $message,
                statusCode: Response::HTTP_INTERNAL_SERVER_ERROR,
            )->toResponse($request);
        });

    })->create();
