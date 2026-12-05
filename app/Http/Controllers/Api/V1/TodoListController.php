<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\Todo\TodoListRequest;
use App\Models\Organization;
use App\Models\TodoList;
use App\Service\TodoService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Custom todo lists are personal, like the todos in them.
 */
class TodoListController extends Controller
{
    /**
     * Get my todo lists
     *
     * @operationId getTodoLists
     */
    public function index(Organization $organization): JsonResponse
    {
        $lists = TodoList::query()
            ->where('organization_id', $organization->getKey())
            ->where('user_id', Auth::id())
            ->orderBy('created_at')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $lists]);
    }

    /**
     * Create todo list
     *
     * @operationId createTodoList
     */
    public function store(Organization $organization, TodoListRequest $request, TodoService $todoService): JsonResponse
    {
        $list = $todoService->ensureList($organization->getKey(), (string) Auth::id(), $request->string('name')->toString());

        return response()->json(['data' => $list->only(['id', 'name'])], 201);
    }

    /**
     * Rename todo list
     *
     * @operationId updateTodoList
     *
     * @throws AuthorizationException|ValidationException
     */
    public function update(Organization $organization, TodoList $todoList, TodoListRequest $request, TodoService $todoService): JsonResponse
    {
        $this->checkOwnership($organization, $todoList);
        $name = $request->string('name')->toString();

        $taken = TodoList::query()
            ->where('organization_id', $organization->getKey())
            ->where('user_id', Auth::id())
            ->where('name', $name)
            ->whereKeyNot($todoList->getKey())
            ->exists();
        if ($taken) {
            throw ValidationException::withMessages(['name' => 'A list with this name already exists.']);
        }

        DB::transaction(function () use ($organization, $todoList, $name, $todoService): void {
            $todoService->query($organization->getKey(), (string) Auth::id())
                ->where('list_name', $todoList->name)
                ->update(['list_name' => $name]);
            $todoList->name = $name;
            $todoList->save();
        });

        return response()->json(['data' => $todoList->only(['id', 'name'])]);
    }

    /**
     * Delete todo list and its todos
     *
     * @operationId deleteTodoList
     *
     * @throws AuthorizationException
     */
    public function destroy(Organization $organization, TodoList $todoList, TodoService $todoService): JsonResponse
    {
        $this->checkOwnership($organization, $todoList);

        DB::transaction(function () use ($organization, $todoList, $todoService): void {
            $todoService->query($organization->getKey(), (string) Auth::id())
                ->where('list_name', $todoList->name)
                ->delete();
            $todoList->delete();
        });

        return response()->json(null, 204);
    }

    /**
     * @throws AuthorizationException
     */
    private function checkOwnership(Organization $organization, TodoList $todoList): void
    {
        if ($todoList->organization_id !== $organization->getKey() || $todoList->user_id !== Auth::id()) {
            throw new AuthorizationException;
        }
    }
}
