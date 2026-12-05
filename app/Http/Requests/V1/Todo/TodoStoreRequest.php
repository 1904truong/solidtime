<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Todo;

use App\Http\Requests\V1\BaseFormRequest;

class TodoStoreRequest extends BaseFormRequest
{
    /**
     * @return array<string, array<string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
