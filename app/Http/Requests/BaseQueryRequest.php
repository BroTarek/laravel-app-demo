<?php

namespace App\Http\Requests;

use App\DTOs\Params\BaseQueryParams;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseQueryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseRules(): array
    {
        return [
            'pageIndex' => ['sometimes', 'integer', 'min:1'],
            'pageSize' => ['sometimes', 'integer', 'min:1', 'max:'.BaseQueryParams::MAX_PAGE_SIZE],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
