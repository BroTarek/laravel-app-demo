<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\User\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function orderEndpoints(): array
    {
        return [
            'index' => ['GET', '/api/v1/orders'],
            'store' => ['POST', '/api/v1/orders'],
            'show' => ['GET', '/api/v1/orders/1'],
            'update' => ['PUT', '/api/v1/orders/1'],
            'destroy' => ['DELETE', '/api/v1/orders/1'],
        ];
    }

    #[DataProvider('orderEndpoints')]
    public function test_returns_401_when_no_token_is_provided(string $method, string $uri): void
    {
        $response = $this->json($method, $uri);

        $response->assertUnauthorized()->assertExactJson([
            'statusCode' => 401,
            'isSuccess' => false,
            'message' => 'Unauthenticated.',
            'data' => null,
            'errors' => null,
        ]);
    }

    #[DataProvider('orderEndpoints')]
    public function test_returns_501_for_authenticated_user_until_implemented(string $method, string $uri): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->json($method, $uri);

        $response->assertStatus(501)->assertExactJson([
            'statusCode' => 501,
            'isSuccess' => false,
            'message' => 'This endpoint is not implemented yet.',
            'data' => null,
            'errors' => null,
        ]);
    }
}
