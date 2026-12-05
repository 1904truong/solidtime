<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\Todo\TodoIndexRequest;
use App\Http\Requests\V1\Todo\TodoStoreRequest;
use App\Http\Requests\V1\Todo\TodoUpdateRequest;
use App\Http\Resources\V1\Todo\TodoResource;
use App\Models\Organization;
use App\Models\Todo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

/**
 * Todos are personal: every member only sees and changes their own.
 * Membership of the organization is checked by the check-organization-member middleware.
 */
class TodoController extends Controller
{
    /**
     * Get my todos of a day
     *
     * @operationId getTodos
     */
    public function index(Organization $organization, TodoIndexRequest $request): AnonymousResourceCollection
    {
        $todos = Todo::query()
            ->where('organization_id', $organization->getKey())
            ->where('user_id', Auth::id())
            ->whereDate('date', $request->string('date')->toString())
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return TodoResource::collection($todos);
    }

    /**
     * Create todo
     *
     * @operationId createTodo
     */
    public function store(Organization $organization, TodoStoreRequest $request): TodoResource
    {
        $todo = new Todo;
        $todo->title = $request->input('title');
        $todo->date = $request->date('date', 'Y-m-d');
        $todo->completed_at = null;
        $todo->user_id = (string) Auth::id();
        $todo->organization_id = $organization->getKey();
        $todo->save();

        return new TodoResource($todo);
    }

    /**
     * Update todo
     *
     * @operationId updateTodo
     *
     * @throws AuthorizationException
     */
    public function update(Organization $organization, Todo $todo, TodoUpdateRequest $request): TodoResource
    {
        $this->checkOwnership($organization, $todo);

        if ($request->has('title')) {
            $todo->title = $request->input('title');
        }
        if ($request->has('date')) {
            $todo->date = $request->date('date', 'Y-m-d');
        }
        if ($request->has('completed')) {
            $todo->completed_at = $request->boolean('completed') ? ($todo->completed_at ?? now()) : null;
        }
        $todo->save();

        return new TodoResource($todo);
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
