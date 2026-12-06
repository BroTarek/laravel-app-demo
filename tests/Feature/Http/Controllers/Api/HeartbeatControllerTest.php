<?php

namespace Tests\Feature\Http\Controllers\Api;

use Tests\TestCase;

class HeartbeatControllerTest extends TestCase
{
    public function test_returns_ok_status_with_current_timestamp(): void
    {
        $this->travelTo('2026-01-01 12:00:00');

        $response = $this->getJson('/api/hello');

        $response->assertOk()->assertExactJson([
            'statusCode' => 200,
            'isSuccess' => true,
            'message' => 'Hello World',
            'data' => [
                'status' => 'ok',
                'timestamp' => '2026-01-01T12:00:00+00:00',
            ],
            'errors' => null,
        ]);
    }
}
