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
            'todoLists.*.*.desc' => ['sometimes', 'nullable', 'string'],
            'todoLists.*.*.time' => ['sometimes', 'nullable', 'string'],
            'todoLists.*.*.color' => ['sometimes', 'nullable', 'string'],
            'todoLists.*.*.alarm' => ['sometimes', 'nullable', 'boolean'],
            'todoLists.*.*.repeatingEvent' => ['sometimes', 'nullable'],
            'repeating_events' => ['sometimes', 'nullable', 'array', 'max:2000'],
            'repeating_events.*.repeating_rule' => ['sometimes', 'string', 'max:1000'],
            'customTodoListIds' => ['sometimes', 'nullable', 'json'],
        ];
    }
}
