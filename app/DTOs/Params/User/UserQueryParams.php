<?php

namespace App\DTOs\Params\User;

use App\DTOs\Params\BaseQueryParams;
use App\Enums\SortOption;
use App\Enums\UserStatus;
use App\Enums\UserType;

final readonly class UserQueryParams extends BaseQueryParams
{
    public function __construct(
        int $pageIndex = 1,
        int $pageSize = self::DEFAULT_PAGE_SIZE,
        ?string $search = null,
        public ?SortOption $sort = null,
        public ?UserStatus $status = null,
        public ?UserType $type = null,
    ) {
        parent::__construct($pageIndex, $pageSize, $search);
    }
}
