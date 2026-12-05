<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Todo;

use App\Http\Requests\V1\BaseFormRequest;

/**
 * Returns the todos between two days, or all todos of custom lists when no range is given.
 */
class TodoIndexRequest extends BaseFormRequest
{
    /**
     * @return array<string, array<string>>
     */
    public function rules(): array
    {
        return [
            'start' => ['required_with:end', 'date_format:Y-m-d'],
            'end' => ['required_with:start', 'date_format:Y-m-d', 'after_or_equal:start'],
        ];
    }
}
