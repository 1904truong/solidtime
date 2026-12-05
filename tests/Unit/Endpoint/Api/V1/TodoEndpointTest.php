<?php

declare(strict_types=1);

namespace Tests\Unit\Endpoint\Api\V1;

use App\Http\Controllers\Api\V1\TodoController;
use App\Models\Todo;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\UsesClass;

#[UsesClass(TodoController::class)]
class TodoEndpointTest extends ApiEndpointTestAbstract
{
    public function test_user_can_create_list_complete_and_delete_own_todo(): void
    {
        // Arrange
        $data = $this->createUserWithPermission();
        Passport::actingAs($data->user);
        $organization = $data->organization->getKey();

        // Act & Assert
        $id = $this->postJson(route('api.v1.todos.store', [$organization]), ['title' => 'Write report', 'date' => '2026-12-05'])
            ->assertCreated()
            ->json('data.id');
        $this->getJson(route('api.v1.todos.index', [$organization, 'start' => '2026-12-05', 'end' => '2026-12-05']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.date', '2026-12-05');
        $this->getJson(route('api.v1.todos.index', [$organization, 'start' => '2026-12-06', 'end' => '2026-12-06']))
            ->assertOk()->assertJsonCount(0, 'data');
        $this->assertNotNull($this->putJson(route('api.v1.todos.update', [$organization, $id]), ['completed' => true])
            ->assertOk()->json('data.completed_at'));
        $this->deleteJson(route('api.v1.todos.destroy', [$organization, $id]))->assertNoContent();
        $this->assertSame(0, Todo::query()->count());
    }

    public function test_user_can_not_see_or_change_todo_of_another_user(): void
    {
        // Arrange
        $data = $this->createUserWithPermission();
        $other = $this->createUserWithPermission();
        $todo = Todo::create([
            'title' => 'Private',
            'date' => '2026-12-05',
            'user_id' => $other->user->getKey(),
            'organization_id' => $data->organization->getKey(),
        ]);
        Passport::actingAs($data->user);
        $organization = $data->organization->getKey();

        // Act & Assert
        $this->getJson(route('api.v1.todos.index', [$organization, 'start' => '2026-12-05', 'end' => '2026-12-05']))
            ->assertOk()->assertJsonCount(0, 'data');
        $this->putJson(route('api.v1.todos.update', [$organization, $todo->getKey()]), ['title' => 'x'])->assertForbidden();
        $this->deleteJson(route('api.v1.todos.destroy', [$organization, $todo->getKey()]))->assertForbidden();
    }

    public function test_completing_a_repeating_todo_creates_the_next_one(): void
    {
        // Arrange
        $data = $this->createUserWithPermission();
        Passport::actingAs($data->user);
        $organization = $data->organization->getKey();
        $id = $this->postJson(route('api.v1.todos.store', [$organization]), ['title' => 'Standup', 'date' => '2026-01-31'])->json('data.id');
        $url = route('api.v1.todos.update', [$organization, $id]);
        $this->putJson($url, ['repeat' => 'monthly', 'subtasks' => [['title' => 'Notes', 'done' => true]]])->assertOk();

        // Act
        $this->putJson($url, ['completed' => true])->assertOk();
        $this->putJson($url, ['completed' => false])->assertOk();
        $this->putJson($url, ['completed' => true])->assertOk();

        // Assert
        $this->assertSame(2, Todo::query()->count());
        $next = Todo::query()->whereNull('completed_at')->firstOrFail();
        $this->assertSame('2026-02-28', $next->date?->format('Y-m-d'));
        $this->assertSame('monthly', $next->repeat);
        $this->assertSame([false], array_column($next->subtasks, 'done'));
    }

    public function test_carry_over_reorder_and_custom_lists(): void
    {
        // Arrange
        $data = $this->createUserWithPermission();
        Passport::actingAs($data->user);
        $organization = $data->organization->getKey();
        $store = route('api.v1.todos.store', [$organization]);
        $old = $this->postJson($store, ['title' => 'Old', 'date' => '2026-12-01'])->json('data.id');
        $new = $this->postJson($store, ['title' => 'New', 'date' => '2026-12-05'])->json('data.id');
        $this->postJson($store, ['title' => 'Someday', 'list_name' => 'Ideas'])->assertCreated();
        $this->postJson($store, ['title' => 'Both', 'list_name' => 'Ideas', 'date' => '2026-12-05'])->assertUnprocessable();

        // Act & Assert
        $this->postJson(route('api.v1.todos.carry-over', [$organization]), ['date' => '2026-12-05'])
            ->assertOk()->assertJsonPath('moved', 1);
        $this->putJson(route('api.v1.todos.reorder', [$organization]), ['ids' => [$old, $new], 'date' => '2026-12-05'])
            ->assertNoContent();
        $this->getJson(route('api.v1.todos.index', [$organization, 'start' => '2026-12-05', 'end' => '2026-12-05']))
            ->assertJsonPath('data.0.id', $old)->assertJsonPath('data.1.id', $new);
        $this->getJson(route('api.v1.todos.index', [$organization]))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.list_name', 'Ideas');
    }

    public function test_reorder_rejects_todos_of_another_user(): void
    {
        // Arrange
        $data = $this->createUserWithPermission();
        $other = $this->createUserWithPermission();
        Passport::actingAs($other->user);
        $id = $this->postJson(route('api.v1.todos.store', [$other->organization->getKey()]), ['title' => 'x', 'date' => '2026-12-05'])->json('data.id');
        Passport::actingAs($data->user);

        // Act & Assert
        $this->putJson(route('api.v1.todos.reorder', [$data->organization->getKey()]), ['ids' => [$id], 'date' => '2026-12-06'])
            ->assertForbidden();
    }

    public function test_import_of_weektodo_backup(): void
    {
        // Arrange
        $data = $this->createUserWithPermission();
        Passport::actingAs($data->user);

        // Act
        $response = $this->postJson(route('api.v1.todos.import', [$data->organization->getKey()]), [
            'todoLists' => [
                '20261205' => [['text' => 'Day task', 'checked' => true, 'subTaskList' => [['text' => 'Sub', 'checked' => false]]]],
                'abc' => [['text' => 'List task', 'checked' => false]],
            ],
            'customTodoListIds' => '[{"listId":"abc","listName":"Groceries"}]',
        ]);

        // Assert
        $response->assertOk()->assertJsonPath('imported', 2);
        $this->assertSame('Groceries', Todo::query()->whereNull('date')->firstOrFail()->list_name);
        $this->assertNotNull(Todo::query()->whereDate('date', '2026-12-05')->firstOrFail()->completed_at);
    }
}
