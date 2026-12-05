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
        $this->getJson(route('api.v1.todos.index', [$organization, 'date' => '2026-12-05']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.date', '2026-12-05');
        $this->getJson(route('api.v1.todos.index', [$organization, 'date' => '2026-12-06']))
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
        $this->getJson(route('api.v1.todos.index', [$organization, 'date' => '2026-12-05']))
            ->assertOk()->assertJsonCount(0, 'data');
        $this->putJson(route('api.v1.todos.update', [$organization, $todo->getKey()]), ['title' => 'x'])->assertForbidden();
        $this->deleteJson(route('api.v1.todos.destroy', [$organization, $todo->getKey()]))->assertForbidden();
    }
}
