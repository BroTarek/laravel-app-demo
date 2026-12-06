<?php

namespace Tests\Unit\DTOs\Params;

use App\DTOs\Params\BaseQueryParams;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BaseQueryParamsTest extends TestCase
{
    public function test_uses_defaults_when_no_arguments_are_given(): void
    {
        $params = new BaseQueryParams;

        $this->assertSame(1, $params->pageIndex);
        $this->assertSame(8, $params->pageSize);
        $this->assertNull($params->search);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function pageIndexCases(): array
    {
        return [
            'zero clamps to 1' => [0, 1],
            'negative clamps to 1' => [-5, 1],
            'valid value is kept' => [3, 3],
        ];
    }

    #[DataProvider('pageIndexCases')]
    public function test_clamps_page_index_to_at_least_1(int $input, int $expected): void
    {
        $params = new BaseQueryParams(pageIndex: $input);

        $this->assertSame($expected, $params->pageIndex);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function pageSizeCases(): array
    {
        return [
            'zero clamps to 1' => [0, 1],
            'negative clamps to 1' => [-1, 1],
            'above max clamps to 50' => [999, 50],
            'max is kept' => [50, 50],
            'valid value is kept' => [20, 20],
        ];
    }

    #[DataProvider('pageSizeCases')]
    public function test_clamps_page_size_between_1_and_50(int $input, int $expected): void
    {
        $params = new BaseQueryParams(pageSize: $input);

        $this->assertSame($expected, $params->pageSize);
    }

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function searchCases(): array
    {
        return [
            'trims and lowercases' => ['  Ali  ', 'ali'],
            'lowercases multibyte text' => ['ÄLI', 'äli'],
            'null stays null' => [null, null],
        ];
    }

    #[DataProvider('searchCases')]
    public function test_normalizes_search(?string $input, ?string $expected): void
    {
        $params = new BaseQueryParams(search: $input);

        $this->assertSame($expected, $params->search);
    }
}
