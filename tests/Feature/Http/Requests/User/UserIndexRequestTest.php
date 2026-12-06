<?php

namespace Tests\Feature\Http\Requests\User;

use App\Http\Requests\User\UserIndexRequest;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserIndexRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/_test/users', function (UserIndexRequest $request) {
            $params = $request->toParams();

            return [
                'pageIndex' => $params->pageIndex,
                'pageSize' => $params->pageSize,
                'search' => $params->search,
                'sort' => $params->sort?->value,
                'status' => $params->status?->value,
                'type' => $params->type?->value,
            ];
        });
    }

    public function test_maps_valid_query_to_params(): void
    {
        $response = $this->getJson('/api/_test/users?pageIndex=2&pageSize=20&search=%20Ali%20&sort=name_desc&status=active&type=3');

        $response->assertOk()->assertExactJson([
            'pageIndex' => 2,
            'pageSize' => 20,
            'search' => 'ali',
            'sort' => 'name_desc',
            'status' => 'active',
            'type' => 3,
        ]);
    }

    public function test_falls_back_to_defaults_when_query_is_empty(): void
    {
        $response = $this->getJson('/api/_test/users');

        $response->assertOk()->assertExactJson([
            'pageIndex' => 1,
            'pageSize' => 8,
            'search' => null,
            'sort' => null,
            'status' => null,
            'type' => null,
        ]);
    }

    public function test_treats_empty_search_as_null(): void
    {
        $response = $this->getJson('/api/_test/users?search=');

        $response->assertOk()->assertJsonPath('search', null);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'page index below 1' => ['pageIndex=0', 'pageIndex', 'The page index field must be at least 1.'],
            'page size above max' => ['pageSize=51', 'pageSize', 'The page size field must not be greater than 50.'],
            'page size not integer' => ['pageSize=abc', 'pageSize', 'The page size field must be an integer.'],
            'search too long' => ['search='.str_repeat('a', 101), 'search', 'The search field must not be greater than 100 characters.'],
            'unknown sort' => ['sort=age_asc', 'sort', 'The selected sort is invalid.'],
            'unknown status' => ['status=deleted', 'status', 'The selected status is invalid.'],
            'unknown type' => ['type=99', 'type', 'The selected type is invalid.'],
        ];
    }

    #[DataProvider('invalidQueries')]
    public function test_rejects_invalid_query_with_422(string $query, string $field, string $message): void
    {
        $response = $this->getJson('/api/_test/users?'.$query);

        $response->assertUnprocessable()->assertJsonPath("errors.{$field}.0", $message);
    }
}
