<?php

declare(strict_types=1);

namespace App\Service;

use App\Models\Todo;
use App\Models\TodoList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class TodoService
{
    /**
     * Colors of WeekToDo mapped to the names used here.
     */
    private const WEEKTODO_COLORS = [
        '#77e785' => 'green', '#06b6d4' => 'blue', '#5e6ef2' => 'blue', '#8b5cf6' => 'purple',
        '#ed56a1' => 'pink', '#ed544b' => 'red', '#f97316' => 'orange', '#f9d54a' => 'yellow',
        '#ba7956' => 'orange', '#6b7280' => 'gray', '#030712' => 'gray',
    ];

    public function ensureList(string $organizationId, string $userId, string $name): TodoList
    {
        return TodoList::query()->firstOrCreate([
            'organization_id' => $organizationId,
            'user_id' => $userId,
            'name' => $name,
        ]);
    }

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

        if ($listName !== null) {
            $this->ensureList($organizationId, $userId, $listName);
        }

        $todo = new Todo;
        $todo->notes = null;
        $todo->time = null;
        $todo->remind = false;
        $todo->color = null;
        $todo->import_hash = null;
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
            $copy->notes = $todo->notes;
            $copy->time = $todo->time;
            $copy->remind = $todo->remind;
            $copy->color = $todo->color;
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
     * Tasks which were imported before are skipped, so the same backup can be imported again.
     *
     * @param  array<int|string, array<array<string, mixed>>>  $todoLists
     * @param  array<array{listId?: string, listName?: string}>  $customLists
     * @param  array<int|string, mixed>  $repeatingEvents
     * @return array{imported: int, skipped: int, unsupported_repeats: int}
     */
    public function importWeekToDo(string $organizationId, string $userId, array $todoLists, array $customLists, array $repeatingEvents = []): array
    {
        $names = array_column($customLists, 'listName', 'listId');
        $known = $this->query($organizationId, $userId)->whereNotNull('import_hash')->pluck('import_hash')->flip();
        $result = ['imported' => 0, 'skipped' => 0, 'unsupported_repeats' => 0];
        // Only the latest open occurrence of a series may repeat, otherwise it would multiply
        $repeating = [];

        // Sorted so that day lists are processed chronologically
        ksort($todoLists, SORT_STRING);

        foreach ($todoLists as $listId => $items) {
            // Day lists are keyed YYYYMMDD, every other key is a custom list
            $listId = (string) $listId;
            $date = preg_match('/^(\d{4})(\d{2})(\d{2})$/', $listId, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? $m[1].'-'.$m[2].'-'.$m[3]
                : null;
            $listName = $date === null ? Str::limit((string) ($names[$listId] ?? 'Imported'), 97) : null;
            if ($listName !== null) {
                $this->ensureList($organizationId, $userId, $listName);
            }
            $occurrences = [];

            foreach ($items as $item) {
                $text = (string) $item['text'];
                $occurrences[$text] = ($occurrences[$text] ?? 0) + 1;
                $hash = sha1((string) json_encode([$date ?? $listName, $text, $occurrences[$text]]));
                if ($known->has($hash)) {
                    $result['skipped']++;

                    continue;
                }

                $todo = $this->create($organizationId, $userId, Str::limit($text, 252), $date, $listName);
                $todo->import_hash = $hash;
                $todo->subtasks = array_values(array_map(
                    fn (array $subtask): array => [
                        'title' => Str::limit($subtask['text'], 252),
                        'done' => (bool) ($subtask['checked'] ?? false),
                    ],
                    $item['subTaskList'] ?? []
                ));
                $todo->completed_at = ($item['checked'] ?? false) ? Carbon::now() : null;
                $notes = trim((string) ($item['desc'] ?? ''));
                $todo->notes = $notes === '' ? null : Str::limit($notes, 4997);
                $time = (string) ($item['time'] ?? '');
                $todo->time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) === 1 ? $time : null;
                $todo->remind = $todo->time !== null && (bool) ($item['alarm'] ?? false);
                $todo->color = self::WEEKTODO_COLORS[strtolower((string) ($item['color'] ?? ''))] ?? null;
                $todo->save();
                $result['imported']++;

                $seriesId = (string) ($item['repeatingEvent'] ?? '');
                if ($seriesId !== '' && $date !== null && $todo->completed_at === null) {
                    $repeating[$seriesId] = $todo;
                }
            }
        }

        foreach ($repeating as $seriesId => $todo) {
            $repeat = $this->repeatFromRule((string) ($repeatingEvents[$seriesId]['repeating_rule'] ?? ''));
            if ($repeat === null) {
                $result['unsupported_repeats']++;

                continue;
            }
            $todo->repeat = $repeat;
            $todo->save();
        }

        return $result;
    }

    /**
     * Only plain endless daily, weekly and monthly rules are supported.
     */
    private function repeatFromRule(string $rule): ?string
    {
        if (preg_match('/(BYDAY|BYWEEKDAY|BYMONTHDAY|COUNT|UNTIL)=|INTERVAL=(?!1(\D|$))/', $rule) === 1) {
            return null;
        }
        if (preg_match('/FREQ=(DAILY|WEEKLY|MONTHLY)/', $rule, $m) !== 1) {
            return null;
        }

        return strtolower($m[1]);
    }
}
