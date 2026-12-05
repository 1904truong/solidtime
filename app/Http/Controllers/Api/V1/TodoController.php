<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\Todo\TodoCarryOverRequest;
use App\Http\Requests\V1\Todo\TodoImportRequest;
use App\Http\Requests\V1\Todo\TodoIndexRequest;
use App\Http\Requests\V1\Todo\TodoReorderRequest;
use App\Http\Requests\V1\Todo\TodoStoreRequest;
use App\Http\Requests\V1\Todo\TodoUpdateRequest;
use App\Http\Resources\V1\Todo\TodoResource;
use App\Models\Organization;
use App\Models\Todo;
use App\Service\TodoService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Todos are personal: every member only sees and changes their own.
 * Membership of the organization is checked by the check-organization-member middleware.
 */
class TodoController extends Controller
{
    /**
     * Get my todos of a date range, or of my custom lists
     *
     * @operationId getTodos
     */
    public function index(Organization $organization, TodoIndexRequest $request, TodoService $todoService): AnonymousResourceCollection
    {
        $query = $todoService->query($organization->getKey(), (string) Auth::id());
        if ($request->has('start')) {
            $query->whereDate('date', '>=', $request->string('start')->toString())
                ->whereDate('date', '<=', $request->string('end')->toString());
        } else {
            $query->whereNotNull('list_name')->orderBy('list_name');
        }

        return TodoResource::collection($query->orderBy('position')->orderBy('created_at')->orderBy('id')->get());
    }

    /**
     * Create todo
     *
     * @operationId createTodo
     */
    public function store(Organization $organization, TodoStoreRequest $request, TodoService $todoService): TodoResource
    {
        $todo = $todoService->create(
            $organization->getKey(),
            (string) Auth::id(),
            $request->input('title'),
            $request->input('date'),
            $request->input('list_name'),
        );

        return new TodoResource($todo);
    }

    /**
     * Update todo
     *
     * @operationId updateTodo
     *
     * @throws AuthorizationException
     */
    public function update(Organization $organization, Todo $todo, TodoUpdateRequest $request, TodoService $todoService): TodoResource
    {
        $this->checkOwnership($organization, $todo);

        DB::transaction(function () use ($todo, $request, $todoService): void {
            if ($request->has('title')) {
                $todo->title = $request->input('title');
            }
            if ($request->has('subtasks')) {
                $todo->subtasks = array_values(array_map(
                    fn (array $subtask): array => ['title' => (string) $subtask['title'], 'done' => (bool) $subtask['done']],
                    (array) $request->input('subtasks')
                ));
            }
            if ($request->has('repeat')) {
                $todo->repeat = $request->input('repeat');
            }
            if ($request->has('notes')) {
                $todo->notes = $request->input('notes');
            }
            if ($request->has('time')) {
                $todo->time = $request->input('time');
            }
            if ($request->has('remind')) {
                $todo->remind = $request->boolean('remind');
            }
            if ($request->has('color')) {
                $todo->color = $request->input('color');
            }
            if ($request->has('completed')) {
                if ($request->boolean('completed')) {
                    $todoService->complete($todo);
                } else {
                    $todo->completed_at = null;
                }
            }
            $todo->save();
        });

        return new TodoResource($todo);
    }

    /**
     * Set the order of a day or custom list, moving todos into it
     *
     * @operationId reorderTodos
     */
    public function reorder(Organization $organization, TodoReorderRequest $request, TodoService $todoService): JsonResponse
    {
        /** @var array<string> $ids */
        $ids = $request->input('ids');
        $todos = $todoService->query($organization->getKey(), (string) Auth::id())->whereIn('id', $ids)->get()->keyBy('id');
        if ($todos->count() !== count($ids)) {
            throw new AuthorizationException;
        }

        $date = $request->input('date');
        DB::transaction(function () use ($ids, $todos, $date, $request, $organization, $todoService): void {
            if ($date === null) {
                $todoService->ensureList($organization->getKey(), (string) Auth::id(), (string) $request->input('list_name'));
            }
            foreach (array_values($ids) as $position => $id) {
                /** @var Todo $todo */
                $todo = $todos->get($id);
                $todo->date = $date !== null ? Carbon::parse($date) : null;
                $todo->list_name = $request->input('list_name');
                $todo->position = $position + 1;
                $todo->save();
            }
        });

        return response()->json(null, 204);
    }

    /**
     * Move unfinished todos of earlier days to a day
     *
     * @operationId carryOverTodos
     */
    public function carryOver(Organization $organization, TodoCarryOverRequest $request, TodoService $todoService): JsonResponse
    {
        $moved = $todoService->carryOver($organization->getKey(), (string) Auth::id(), $request->string('date')->toString());

        return response()->json(['moved' => $moved]);
    }

    /**
     * Import a WeekToDo backup
     *
     * @operationId importTodos
     */
    public function import(Organization $organization, TodoImportRequest $request, TodoService $todoService): JsonResponse
    {
        /** @var array<array{listId?: string, listName?: string}> $customLists */
        $customLists = json_decode((string) $request->input('customTodoListIds', '[]'), true) ?: [];

        $result = DB::transaction(fn (): array => $todoService->importWeekToDo(
            $organization->getKey(),
            (string) Auth::id(),
            (array) $request->input('todoLists'),
            $customLists,
            (array) $request->input('repeating_events', []),
        ));

        return response()->json($result);
    }

    /**
     * Delete todo
     *
     * @operationId deleteTodo
     *
     * @throws AuthorizationException
     */
    public function destroy(Organization $organization, Todo $todo): JsonResponse
    {
        $this->checkOwnership($organization, $todo);

        $todo->delete();

        return response()->json(null, 204);
    }

    /**
     * @throws AuthorizationException
     */
    private function checkOwnership(Organization $organization, Todo $todo): void
    {
        if ($todo->organization_id !== $organization->getKey() || $todo->user_id !== Auth::id()) {
            throw new AuthorizationException;
        }
    }
}
