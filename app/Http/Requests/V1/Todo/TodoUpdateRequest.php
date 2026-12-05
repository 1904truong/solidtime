<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Todo;

use App\Http\Requests\V1\BaseFormRequest;
use App\Models\Todo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class TodoUpdateRequest extends BaseFormRequest
{
    /**
     * @return array<string, array<string|ValidationRule|\Illuminate\Contracts\Validation\Rule|\Stringable>>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'completed' => ['sometimes', 'required', 'boolean'],
            'repeat' => ['sometimes', 'nullable', Rule::in(Todo::REPEATS)],
            'subtasks' => ['sometimes', 'present', 'array', 'max:100'],
            'subtasks.*.title' => ['required', 'string', 'max:255'],
            'subtasks.*.done' => ['required', 'boolean'],
        ];
    }
}
