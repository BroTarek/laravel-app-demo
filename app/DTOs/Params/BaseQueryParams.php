<?php

namespace App\DTOs\Params;

readonly class BaseQueryParams
{
    public const int MAX_PAGE_SIZE = 50;

    public const int DEFAULT_PAGE_SIZE = 8;

    public int $pageIndex;

    public int $pageSize;

    public ?string $search;

    public function __construct(
        int $pageIndex = 1,
        int $pageSize = self::DEFAULT_PAGE_SIZE,
        ?string $search = null,
    ) {
        $this->pageIndex = max(1, $pageIndex);
        $this->pageSize = min(max(1, $pageSize), self::MAX_PAGE_SIZE);
        $this->search = $search !== null ? mb_strtolower(trim($search)) : null;
    }
}
