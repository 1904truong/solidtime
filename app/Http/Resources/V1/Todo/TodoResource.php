<?php

declare(strict_types=1);

namespace App\Http\Resources\V1\Todo;

use App\Http\Resources\V1\BaseResource;
use App\Models\Todo;
use Illuminate\Http\Request;

/**
 * @property Todo $resource
 */
class TodoResource extends BaseResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'date' => $this->formatDate($this->resource->date),
            'list_name' => $this->resource->list_name,
            'position' => $this->resource->position,
            'subtasks' => $this->resource->subtasks,
            'repeat' => $this->resource->repeat,
            'notes' => $this->resource->notes,
            'time' => $this->resource->time,
            'remind' => $this->resource->remind,
            'color' => $this->resource->color,
            'completed_at' => $this->formatDateTime($this->resource->completed_at),
        ];
    }
}
