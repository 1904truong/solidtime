<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Todo;

use App\Http\Requests\V1\BaseFormRequest;

/**
 * The new content, in order, of one day or one custom list.
 */
class TodoReorderRequest extends BaseFormRequest
{
    /**
     * @return array<string, array<string>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['required', 'uuid', 'distinct'],
            'date' => ['required_without:list_name', 'prohibits:list_name', 'date_format:Y-m-d'],
            'list_name' => ['required_without:date', 'string', 'max:100'],
        ];
    }
}
