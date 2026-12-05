<?php

declare(strict_types=1);

namespace App\Service;

use App\Models\Todo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class TodoService
{
    /**
     * @return Builder<Todo>
     */
    public function query(string $organizationId, string $userId): Builder
    {
        return Todo::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $userId);
    }

    public function create(string $organizationId, string $userId, string $title, ?string $date, ?string $listName): Todo
    {
        $query = $this->query($organizationId, $userId);
        $query = $date !== null ? $query->whereDate('date', $date) : $query->where('list_name', $listName);

        $todo = new Todo;
        $todo->title = $title;
        $todo->date = $date !== null ? Carbon::parse($date) : null;
        $todo->list_name = $listName;
        $todo->position = ((int) $query->max('position')) + 1;
        $todo->subtasks = [];
        $todo->repeat = null;
        $todo->completed_at = null;
        $todo->user_id = $userId;
        $todo->organization_id = $organizationId;
        $todo->save();

        return $todo;
    }

    /**
     * Completing a repeating todo creates the next occurrence, which takes over the repetition.
     */
    public function complete(Todo $todo): void
    {
        if ($todo->completed_at !== null) {
            return;
        }
        $todo->completed_at = Carbon::now();

        if ($todo->repeat !== null && $todo->date !== null) {
            $next = match ($todo->repeat) {
                'daily' => $todo->date->copy()->addDay(),
                'weekly' => $todo->date->copy()->addWeek(),
                default => $todo->date->copy()->addMonthNoOverflow(),
            };
            $copy = $this->create($todo->organization_id, $todo->user_id, $todo->title, $next->format('Y-m-d'), null);
            $copy->repeat = $todo->repeat;
            $copy->subtasks = array_map(
                fn (array $subtask): array => ['title' => $subtask['title'], 'done' => false],
                $todo->subtasks
            );
            $copy->save();
            $todo->repeat = null;
        }
    }

    /**
     * Moves all unfinished todos of earlier days to the given day.
     */
    public function carryOver(string $organizationId, string $userId, string $date): int
    {
        $todos = $this->query($organizationId, $userId)
            ->whereNull('completed_at')
            ->whereDate('date', '<', $date)
            ->orderBy('date')
            ->orderBy('position')
            ->get();
        $position = (int) $this->query($organizationId, $userId)->whereDate('date', $date)->max('position');

        foreach ($todos as $todo) {
            $todo->date = Carbon::parse($date);
            $todo->position = ++$position;
            $todo->save();
        }

        return $todos->count();
    }

    /**
     * @param  array<int|string, array<array{text: string, checked?: bool, subTaskList?: array<array{text: string, checked?: bool}>|null}>>  $todoLists
     * @param  array<array{listId?: string, listName?: string}>  $customLists
     */
    public function importWeekToDo(string $organizationId, string $userId, array $todoLists, array $customLists): int
    {
        $names = array_column($customLists, 'listName', 'listId');
        $count = 0;

        foreach ($todoLists as $listId => $items) {
            // Day lists are keyed YYYYMMDD, every other key is a custom list
            $listId = (string) $listId;
            $date = preg_match('/^(\d{4})(\d{2})(\d{2})$/', $listId, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? $m[1].'-'.$m[2].'-'.$m[3]
                : null;
            $listName = $date === null ? Str::limit((string) ($names[$listId] ?? 'Imported'), 97) : null;

            foreach ($items as $item) {
                $todo = $this->create($organizationId, $userId, Str::limit($item['text'], 252), $date, $listName);
                $todo->subtasks = array_values(array_map(
                    fn (array $subtask): array => [
                        'title' => Str::limit($subtask['text'], 252),
                        'done' => (bool) ($subtask['checked'] ?? false),
                    ],
                    $item['subTaskList'] ?? []
                ));
                $todo->completed_at = ($item['checked'] ?? false) ? Carbon::now() : null;
                $todo->save();
                $count++;
            }
        }

        return $count;
    }
}
