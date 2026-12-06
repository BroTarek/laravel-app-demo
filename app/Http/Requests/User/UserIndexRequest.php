<?php

namespace App\Http\Requests\User;

use App\DTOs\Params\BaseQueryParams;
use App\DTOs\Params\User\UserQueryParams;
use App\Enums\SortOption;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Requests\BaseQueryRequest;
use Illuminate\Validation\Rule;

final class UserIndexRequest extends BaseQueryRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->baseRules(),
            'sort' => ['sometimes', 'nullable', Rule::enum(SortOption::class)],
            'status' => ['sometimes', 'nullable', Rule::enum(UserStatus::class)],
            'type' => ['sometimes', 'nullable', Rule::enum(UserType::class)],
        ];
    }

    public function toParams(): UserQueryParams
    {
        return new UserQueryParams(
            pageIndex: $this->integer('pageIndex', 1),
            pageSize: $this->integer('pageSize', BaseQueryParams::DEFAULT_PAGE_SIZE),
            search: $this->string('search')->toString() ?: null,
            sort: $this->enum('sort', SortOption::class),
            status: $this->enum('status', UserStatus::class),
            type: $this->enum('type', UserType::class),
        );
    }
}
