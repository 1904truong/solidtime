<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Custom list of a user within an organization. Its todos refer to it by name.
 *
 * @property string $id
 * @property string $name
 * @property string $user_id
 * @property string $organization_id
 */
class TodoList extends Model
{
    use HasUuids;
}
