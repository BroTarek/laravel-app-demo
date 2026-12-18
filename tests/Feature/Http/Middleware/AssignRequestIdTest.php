<?php

namespace Tests\Feature\Http\Middleware;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AssignRequestIdTest extends TestCase
{
    public function test_generates_a_uuid_request_id_when_none_is_sent(): void
    {
        $response = $this->getJson('/api/hello');

        $response->assertOk();
        $this->assertTrue(Str::isUuid((string) $response->headers->get('X-Request-Id')));
    }

    public function test_keeps_a_well_formed_incoming_request_id(): void
    {
        $response = $this->getJson('/api/hello', ['X-Request-Id' => 'lb-7f3a9c21.trace_01']);

        $response->assertHeader('X-Request-Id', 'lb-7f3a9c21.trace_01');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedRequestIds(): array
    {
        return [
            'too short' => ['abc'],
            'too long' => [str_repeat('a', 129)],
            'contains spaces' => ['request id with spaces'],
            'contains markup' => ['<script>alert(1)</script>'],
        ];
    }

    #[DataProvider('malformedRequestIds')]
    public function test_replaces_a_malformed_incoming_request_id(string $incoming): void
    {
        $response = $this->getJson('/api/hello', ['X-Request-Id' => $incoming]);

        $requestId = (string) $response->headers->get('X-Request-Id');
        $this->assertNotSame($incoming, $requestId);
        $this->assertTrue(Str::isUuid($requestId));
    }

    public function test_adds_request_id_to_context_for_logs_and_jobs(): void
    {
        Route::get('/api/_test/context', fn (): array => ['request_id' => Context::get('request_id')]);

        $response = $this->getJson('/api/_test/context', ['X-Request-Id' => 'trace-12345678']);

        $response->assertExactJson(['request_id' => 'trace-12345678']);
    }

    public function test_returns_request_id_on_error_responses(): void
    {
        $response = $this->getJson('/api/non-existent', ['X-Request-Id' => 'trace-12345678']);

        $response->assertNotFound()->assertHeader('X-Request-Id', 'trace-12345678');
    }
}
