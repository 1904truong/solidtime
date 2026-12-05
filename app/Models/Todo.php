<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Personal task of a user within an organization. It belongs either to a day or to a custom list.
 *
 * @property string $id
 * @property string $title
 * @property Carbon|null $date
 * @property string|null $list_name
 * @property int $position
 * @property list<array{title: string, done: bool}> $subtasks
 * @property string|null $repeat
 * @property string|null $notes
 * @property string|null $time
 * @property bool $remind
 * @property string|null $color
 * @property string|null $import_hash
 * @property Carbon|null $completed_at
 * @property string $user_id
 * @property string $organization_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Todo extends Model
{
    use HasUuids;

    public const REPEATS = ['daily', 'weekly', 'monthly'];

    public const COLORS = ['red', 'orange', 'yellow', 'green', 'blue', 'purple', 'pink', 'gray'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'title' => 'string',
        'date' => 'date',
        'position' => 'integer',
        'subtasks' => 'array',
        'remind' => 'boolean',
        'completed_at' => 'datetime',
    ];
}
