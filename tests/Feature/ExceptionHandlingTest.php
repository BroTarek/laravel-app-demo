<?php

namespace Tests\Feature;

use App\Exceptions\BadRequestException;
use App\Exceptions\DomainException;
use App\Exceptions\NotFound\UserNotFoundException;
use App\Exceptions\NotImplementedException;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Exceptions\UnauthorizedException;
use App\Models\User\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ExceptionHandlingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unknown_api_route_returns_404_envelope(): void
    {
        $response = $this->getJson('/api/non-existent');

        $response->assertNotFound()->assertExactJson([
            'statusCode' => 404,
            'isSuccess' => false,
            'message' => 'Resource not found.',
            'data' => null,
            'errors' => null,
        ]);
    }

    public function test_unknown_api_route_returns_json_envelope_without_accept_header(): void
    {
        $response = $this->get('/api/non-existent');

        $response->assertNotFound()->assertJsonPath('isSuccess', false);
    }

    public function test_unknown_web_route_renders_html_404(): void
    {
        $response = $this->get('/non-existent');

        $response->assertNotFound()->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function test_unknown_web_route_returns_json_envelope_when_json_is_expected(): void
    {
        $response = $this->getJson('/non-existent');

        $response->assertNotFound()->assertJsonPath('message', 'Resource not found.');
    }

    public function test_missing_model_returns_404_envelope(): void
    {
        Route::get('/api/_test/users/{id}', fn (int $id) => User::query()->findOrFail($id));

        $response = $this->getJson('/api/_test/users/999');

        $response->assertNotFound()->assertJsonPath('message', 'Resource not found.');
    }

    /**
     * @return array<string, array{DomainException, int, string, array<string, string>|null}>
     */
    public static function domainExceptions(): array
    {
        return [
            'user not found' => [UserNotFoundException::byId(1), 404, "User with ID '1' was not found.", null],
            'bad request with errors' => [new BadRequestException('Invalid', ['field' => 'err']), 400, 'Invalid', ['field' => 'err']],
            'unauthorized' => [new UnauthorizedException, 401, 'Invalid Email or Password', null],
            'not implemented' => [new NotImplementedException, 501, 'This endpoint is not implemented yet.', null],
            'payment gateway unavailable' => [new PaymentGatewayException, 502, 'Payment provider is unavailable. Please try again later.', null],
        ];
    }

    /**
     * @param  array<string, string>|null  $errors
     */
    #[DataProvider('domainExceptions')]
    public function test_domain_exception_renders_its_status_and_envelope(DomainException $exception, int $status, string $message, ?array $errors): void
    {
        Route::get('/api/_test/domain', fn () => throw $exception);

        $response = $this->getJson('/api/_test/domain');

        $response->assertStatus($status)->assertExactJson([
            'statusCode' => $status,
            'isSuccess' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ]);
    }

    public function test_validation_failure_returns_422_envelope_with_field_errors(): void
    {
        Route::post('/api/_test/validate', fn (Request $request) => $request->validate(['email' => ['required', 'email']]));

        $response = $this->postJson('/api/_test/validate');

        $response->assertUnprocessable()->assertExactJson([
            'statusCode' => 422,
            'isSuccess' => false,
            'message' => 'Validation failed.',
            'data' => null,
            'errors' => ['email' => ['The email field is required.']],
        ]);
    }

    public function test_forbidden_returns_403_envelope(): void
    {
        Route::get('/api/_test/forbidden', fn () => abort(403));

        $response = $this->getJson('/api/_test/forbidden');

        $response->assertForbidden()
            ->assertJsonPath('statusCode', 403)
            ->assertJsonPath('isSuccess', false)
            ->assertJsonPath('message', 'Forbidden');
    }

    public function test_wrong_http_method_returns_405_envelope(): void
    {
        $response = $this->postJson('/api/hello');

        $response->assertMethodNotAllowed()
            ->assertJsonPath('statusCode', 405)
            ->assertJsonPath('isSuccess', false)
            ->assertJsonPath('message', 'The POST method is not supported for route api/hello. Supported methods: GET, HEAD.');
    }

    public function test_unexpected_error_hides_message_when_debug_is_off(): void
    {
        Exceptions::fake();
        config()->set('app.debug', false);
        Route::get('/api/_test/crash', fn () => throw new RuntimeException('secret db details'));

        $response = $this->getJson('/api/_test/crash');

        $response->assertInternalServerError()->assertExactJson([
            'statusCode' => 500,
            'isSuccess' => false,
            'message' => 'An unexpected error occurred on the server.',
            'data' => null,
            'errors' => null,
        ]);
        $response->assertDontSee('secret db details', false);
    }

    public function test_unexpected_error_shows_message_when_debug_is_on(): void
    {
        Exceptions::fake();
        config()->set('app.debug', true);
        Route::get('/api/_test/crash', fn () => throw new RuntimeException('secret db details'));

        $response = $this->getJson('/api/_test/crash');

        $response->assertInternalServerError()->assertJsonPath('message', 'secret db details');
    }

    public function test_unexpected_error_is_reported(): void
    {
        Exceptions::fake();
        Route::get('/api/_test/crash', fn () => throw new RuntimeException('secret db details'));

        $this->getJson('/api/_test/crash');

        Exceptions::assertReported(RuntimeException::class);
    }

    /**
     * @return array<string, array{DomainException}>
     */
    public static function clientDomainExceptions(): array
    {
        return [
            'user not found (404)' => [UserNotFoundException::byId(1)],
            'bad request (400)' => [new BadRequestException('Invalid')],
            'unauthorized (401)' => [new UnauthorizedException],
        ];
    }

    #[DataProvider('clientDomainExceptions')]
    public function test_client_domain_exception_is_not_reported(DomainException $exception): void
    {
        Exceptions::fake();
        Route::get('/api/_test/domain', fn () => throw $exception);

        $this->getJson('/api/_test/domain');

        Exceptions::assertNotReported($exception::class);
    }

    public function test_server_domain_exception_is_reported(): void
    {
        Exceptions::fake();
        Route::get('/api/_test/domain', fn () => throw new PaymentGatewayException);

        $this->getJson('/api/_test/domain');

        Exceptions::assertReported(PaymentGatewayException::class);
    }
}
