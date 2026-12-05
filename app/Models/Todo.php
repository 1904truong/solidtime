<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Personal daily task of a user within an organization.
 *
 * @property string $id
 * @property string $title
 * @property Carbon $date
 * @property Carbon|null $completed_at
 * @property string $user_id
 * @property string $organization_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Todo extends Model
{
    use HasUuids;

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'title' => 'string',
        'date' => 'date',
        'completed_at' => 'datetime',
    ];
}
