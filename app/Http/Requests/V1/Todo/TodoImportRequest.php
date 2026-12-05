<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Todo;

use App\Http\Requests\V1\BaseFormRequest;

/**
 * Content of a WeekToDo backup file (.wtdb).
 */
class TodoImportRequest extends BaseFormRequest
{
    /**
     * @return array<string, array<string>>
     */
    public function rules(): array
    {
        return [
            'todoLists' => ['required', 'array', 'max:2000'],
            'todoLists.*' => ['array', 'max:500'],
            'todoLists.*.*.text' => ['required', 'string'],
            'todoLists.*.*.checked' => ['sometimes', 'boolean'],
            'todoLists.*.*.subTaskList' => ['sometimes', 'nullable', 'array', 'max:100'],
            'todoLists.*.*.subTaskList.*.text' => ['required', 'string'],
            'todoLists.*.*.subTaskList.*.checked' => ['sometimes', 'boolean'],
            'customTodoListIds' => ['sometimes', 'nullable', 'json'],
        ];
    }
}
