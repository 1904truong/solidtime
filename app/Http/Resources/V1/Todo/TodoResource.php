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
     * @return array<string, string|bool|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'date' => $this->formatDate($this->resource->date),
            'completed_at' => $this->formatDateTime($this->resource->completed_at),
        ];
    }
}
