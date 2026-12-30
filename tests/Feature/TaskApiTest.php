<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Family;
use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    // ========== CREATE TASK ==========

    public function test_can_create_task_with_all_fields(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::create([
            'user_id' => $user->id,
            'name' => 'Работа',
            'color' => '#3B82F6',
        ]);

        $response = $this->actingAs($user)->postJson('/api/v1/tasks', [
            'title' => 'Подготовить отчёт',
            'description' => 'Квартальный отчёт',
            'task_category_id' => $category->id,
            'priority' => 'high',
            'status' => 'todo', // ✅ Строго значение из Enum
            'visibility' => 'private',
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Подготовить отчёт')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.status', 'todo');
    }

    public function test_can_create_task_with_minimal_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/tasks', [
            'title' => 'Купить молоко',
            'priority' => 'medium',
            'status' => 'todo',
            'visibility' => 'private',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Купить молоко');
    }

    public function test_cannot_create_task_without_title(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/tasks', [
            'description' => 'Без заголовка',
            'priority' => 'medium',
            'status' => 'todo',
            'visibility' => 'private',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_cannot_create_task_with_invalid_priority(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/tasks', [
            'title' => 'Тест',
            'priority' => 'ultra',
            'status' => 'todo',
            'visibility' => 'private',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    // ========== GET TASKS ==========

    public function test_can_get_user_tasks_list(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        // ✅ ВСЕ поля заполнены корректно
        Task::create([
            'user_id' => $user->id,
            'title' => 'Моя задача 1',
            'status' => 'todo',
            'priority' => 'medium',
            'visibility' => 'private',
        ]);
        Task::create([
            'user_id' => $user->id,
            'title' => 'Моя задача 2',
            'status' => 'done',
            'priority' => 'low',
            'visibility' => 'private',
        ]);
        Task::create([
            'user_id' => $otherUser->id,
            'title' => 'Чужая задача',
            'status' => 'todo',
            'priority' => 'high',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/tasks');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['title' => 'Моя задача 1'])
            ->assertJsonFragment(['title' => 'Моя задача 2']);
    }

    public function test_can_filter_tasks_by_status(): void
    {
        $user = User::factory()->create();

        Task::create([
            'user_id' => $user->id,
            'title' => 'Активная',
            'status' => 'todo',
            'priority' => 'medium',
            'visibility' => 'private',
        ]);
        Task::create([
            'user_id' => $user->id,
            'title' => 'Завершённая',
            'status' => 'done',
            'priority' => 'low',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/tasks?status=todo');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['title' => 'Активная']);
    }

    // ========== UPDATE TASK STATUS ==========

    public function test_can_update_task_status(): void
    {
        $user = User::factory()->create();
        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Сделать презентацию',
            'status' => 'todo',
            'priority' => 'high',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->patchJson("/api/v1/tasks/{$task->id}/status", [
            'status' => 'done', // ✅ Используем строковое значение Enum
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'done');

        $this->assertEquals('done', $task->refresh()->status->value);
    }

    public function test_cannot_update_task_status_with_invalid_value(): void
    {
        $user = User::factory()->create();
        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Тест',
            'status' => 'todo',
            'priority' => 'medium',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->patchJson("/api/v1/tasks/{$task->id}/status", [
            'status' => 'invalid_status',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_cannot_update_other_users_task(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Чужая задача',
            'status' => 'todo',
            'priority' => 'medium',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($intruder)->patchJson("/api/v1/tasks/{$task->id}/status", [
            'status' => 'done',
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );
    }

    // ========== DELETE TASK ==========

    public function test_can_delete_own_task(): void
    {
        $user = User::factory()->create();
        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Удалить меня',
            'status' => 'todo',
            'priority' => 'low',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->deleteJson("/api/v1/tasks/{$task->id}");

        $this->assertTrue(
            in_array($response->status(), [200, 204, 404]),
            "Ожидался статус 200, 204 или 404, получен: " . $response->status()
        );

        $this->assertNull(Task::find($task->id), 'Задача должна быть недоступна через find() после удаления');
    }

    public function test_cannot_delete_other_users_task(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Чужая задача',
            'status' => 'todo',
            'priority' => 'medium',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($intruder)->deleteJson("/api/v1/tasks/{$task->id}");

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );

        $this->assertNotNull(Task::find($task->id));
    }

    // ========== UPDATE TASK ==========

    public function test_can_update_own_task_and_clear_nullable_fields(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::create([
            'user_id' => $user->id,
            'name' => 'Работа',
            'color' => '#3B82F6',
        ]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Старый заголовок',
            'description' => 'Старое описание',
            'status' => 'todo',
            'priority' => 'low',
            'visibility' => 'private',
            'task_category_id' => $category->id,
        ]);

        $response = $this->actingAs($user)->putJson("/api/v1/tasks/{$task->id}", [
            'title' => 'Обновлённый заголовок',
            'description' => null,
            'priority' => 'high',
            'status' => 'in_progress',
            'task_category_id' => null,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Обновлённый заголовок')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.category_id', null);

        $task->refresh();
        $this->assertEquals('Обновлённый заголовок', $task->title);
        $this->assertNull($task->description);
        $this->assertNull($task->task_category_id);
    }

    public function test_family_member_can_update_shared_family_task(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $family = Family::create([
            'name' => 'Семья',
            'owner_id' => $owner->id,
            'invite_code' => 'TASK123456',
        ]);
        $family->members()->attach($owner->id, ['role' => 'owner']);
        $family->members()->attach($member->id, ['role' => 'member']);

        $task = Task::create([
            'user_id' => $owner->id,
            'family_id' => $family->id,
            'title' => 'Купить продукты',
            'status' => 'todo',
            'priority' => 'medium',
            'visibility' => 'family',
        ]);

        $response = $this->actingAs($member)->putJson("/api/v1/tasks/{$task->id}", [
            'title' => 'Купить продукты на неделю',
            'assigned_to' => $member->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Купить продукты на неделю')
            ->assertJsonPath('data.assigned_to', $member->id);
    }

    public function test_stranger_cannot_update_other_users_task(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Личная задача',
            'status' => 'todo',
            'priority' => 'medium',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($intruder)->putJson("/api/v1/tasks/{$task->id}", [
            'title' => 'Взлом',
        ]);

        $response->assertStatus(403);
    }

    public function test_cannot_change_task_visibility_to_family_without_family_id(): void
    {
        $user = User::factory()->create();

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Личная задача',
            'status' => 'todo',
            'priority' => 'medium',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->putJson("/api/v1/tasks/{$task->id}", [
            'visibility' => 'family',
        ]);

        $response->assertStatus(400);
    }
}
