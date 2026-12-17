<?php

namespace Tests\Feature\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RateLimitServiceProviderTest extends TestCase
{
    public function test_api_limiter_returns_429_envelope_after_60_requests_per_minute(): void
    {
        $this->freezeTime();
        $this->sendRequests('/api/hello', 60, '10.0.0.1')->assertOk();

        $response = $this->sendRequests('/api/hello', 1, '10.0.0.1');

        $response->assertTooManyRequests()
            ->assertHeader('Retry-After', '60')
            ->assertHeader('X-RateLimit-Remaining', '0')
            ->assertExactJson([
                'statusCode' => 429,
                'isSuccess' => false,
                'message' => 'Too many requests. Please slow down.',
                'data' => null,
                'errors' => null,
            ]);
    }

    public function test_api_limiter_counts_each_ip_separately(): void
    {
        $this->sendRequests('/api/hello', 60, '10.0.0.1');

        $response = $this->sendRequests('/api/hello', 1, '10.0.0.2');

        $response->assertOk();
    }

    public function test_auth_limiter_returns_429_envelope_after_5_requests_per_minute(): void
    {
        Route::middleware('throttle:auth')->post('/api/_test/login', fn () => 'ok');
        $this->sendRequests('/api/_test/login', 5, '10.0.0.1', 'POST')->assertOk();

        $response = $this->sendRequests('/api/_test/login', 1, '10.0.0.1', 'POST');

        $response->assertTooManyRequests()->assertJsonPath('message', 'Too many requests. Please slow down.');
    }

    /**
     * Send the given number of requests from one IP and return the last response.
     *
     * @return TestResponse<Response>
     */
    private function sendRequests(string $uri, int $count, string $ip, string $method = 'GET'): TestResponse
    {
        for ($i = 1; $i < $count; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->json($method, $uri);
        }

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->json($method, $uri);
    }
}
