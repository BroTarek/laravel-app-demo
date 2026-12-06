<?php

namespace Tests\Unit\Http\Responses;

use App\Http\Responses\ApiResponse;
use PHPUnit\Framework\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_success_defaults_to_200_with_generic_message(): void
    {
        $response = ApiResponse::success(['id' => 1]);

        $this->assertSame(200, $response->statusCode);
        $this->assertTrue($response->isSuccess);
        $this->assertSame('Operation Successful', $response->message);
        $this->assertSame(['id' => 1], $response->data);
        $this->assertNull($response->errors);
    }

    public function test_error_defaults_to_400_without_data(): void
    {
        $response = ApiResponse::error('Invalid', errors: ['field' => 'err']);

        $this->assertSame(400, $response->statusCode);
        $this->assertFalse($response->isSuccess);
        $this->assertSame('Invalid', $response->message);
        $this->assertNull($response->data);
        $this->assertSame(['field' => 'err'], $response->errors);
    }
}
