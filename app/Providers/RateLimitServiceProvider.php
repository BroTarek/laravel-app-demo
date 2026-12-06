<?php

namespace App\Providers;

use App\Http\Responses\ApiResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class RateLimitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip())
                ->response($this->tooManyRequests(...));
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->ip())
                ->response($this->tooManyRequests(...));
        });
    }

    /**
     * @param  array<string, string|int>  $headers
     */
    private function tooManyRequests(Request $request, array $headers): JsonResponse
    {
        return ApiResponse::error(
            message: 'Too many requests. Please slow down.',
            statusCode: Response::HTTP_TOO_MANY_REQUESTS,
        )->toResponse($request)->withHeaders($headers);
    }
}
