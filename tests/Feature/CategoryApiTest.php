<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\ExpenseCategory;
use App\Models\IncomeCategory;
use App\Models\ShoppingCategory;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_expense_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/expense-categories', [
            'name' => 'Транспорт',
            'icon' => '🚗',
            'color' => '#3B82F6',
            'monthly_budget' => 10000,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Транспорт')
            ->assertJsonPath('monthly_budget', 10000) // ✅ Целое число
            ->assertJsonPath('is_family', false);
    }

    public function test_cannot_delete_category_if_in_use(): void
    {
        $user = User::factory()->create();

        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Тестовый счёт',
            'type' => 'bank', // ✅ ИСПРАВЛЕНО
            'balance' => 10000,
            'currency' => 'RUB',
        ]);

        $category = ExpenseCategory::create([
            'user_id' => $user->id,
            'name' => 'Тест',
            'monthly_budget' => 1000,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'account_id' => $account->id, // ✅ Теперь ID реальный
            'expense_category_id' => $category->id,
            'type' => 'expense',
            'amount' => 100,
            'currency' => 'RUB',
            'title' => 'Тест',
            'transaction_date' => now(),
        ]);

        $response = $this->actingAs($user)->deleteJson("/api/expense-categories/{$category->id}");

        $response->assertStatus(400)
            ->assertJsonPath('message', 'Нельзя удалить категорию, которая используется в транзакциях.');
    }

    // ========== INCOME CATEGORY TESTS ==========

    public function test_can_create_income_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/income-categories', [
            'name' => 'Зарплата',
            'icon' => '💰',
            'color' => '#10B981',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Зарплата')
            ->assertJsonPath('icon', '💰')
            ->assertJsonPath('color', '#10B981')
            ->assertJsonPath('is_family', false);
    }

    public function test_can_update_income_category(): void
    {
        $user = User::factory()->create();
        $category = IncomeCategory::create([
            'user_id' => $user->id,
            'name' => 'Старое название',
            'icon' => '💰',
            'color' => '#10B981',
        ]);

        $response = $this->actingAs($user)->putJson("/api/income-categories/{$category->id}", [
            'name' => 'Новое название',
            'icon' => '💵',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Новое название')
            ->assertJsonPath('icon', '💵');
    }

    public function test_cannot_delete_income_category_if_in_use(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Счёт', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB', 'visibility' => 'private',
        ]);
        $category = IncomeCategory::create([
            'user_id' => $user->id, 'name' => 'Зарплата',
        ]);

        // Создаём транзакцию дохода с этой категорией
        Transaction::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'income_category_id' => $category->id,
            'type' => 'income',
            'amount' => 50000,
            'currency' => 'RUB',
            'title' => 'Зарплата',
            'transaction_date' => now(),
        ]);

        $response = $this->actingAs($user)->deleteJson("/api/income-categories/{$category->id}");

        $response->assertStatus(400)
            ->assertJsonPath('message', 'Нельзя удалить категорию, которая используется в транзакциях.');
    }

    // ========== SHOPPING CATEGORY TESTS ==========

    public function test_can_create_shopping_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/shopping-categories', [
            'name' => 'Бытовая химия',
            'icon' => '🧴',
            'color' => '#8B5CF6',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Бытовая химия')
            ->assertJsonPath('icon', '🧴')
            ->assertJsonPath('color', '#8B5CF6')
            ->assertJsonPath('is_family', false);
    }

    public function test_can_update_shopping_category(): void
    {
        $user = User::factory()->create();
        $category = \App\Models\ShoppingCategory::create([
            'user_id' => $user->id,
            'name' => 'Старое',
            'icon' => '🧴',
            'color' => '#8B5CF6',
        ]);

        $response = $this->actingAs($user)->putJson("/api/shopping-categories/{$category->id}", [
            'name' => 'Новое название',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Новое название');
    }

    public function test_cannot_delete_shopping_category_if_in_use(): void
    {
        $user = User::factory()->create();
        $category = ShoppingCategory::create([
            'user_id' => $user->id, 'name' => 'Продукты',
        ]);

        // Создаём список покупок и добавляем товар с этой категорией
        $list = ShoppingList::create([
            'user_id' => $user->id, 'name' => 'Тест', 'status' => 'active', 'visibility' => 'private',
        ]);
        ShoppingItem::create([
            'shopping_list_id' => $list->id,
            'shopping_category_id' => $category->id,
            'name' => 'Молоко',
            'quantity' => 1,
            'is_bought' => false,
        ]);

        $response = $this->actingAs($user)->deleteJson("/api/shopping-categories/{$category->id}");

        $response->assertStatus(400)
            ->assertJsonPath('message', 'Нельзя удалить категорию, которая используется в списках покупок.');
    }

    // ========== TASK CATEGORY TESTS ==========

    public function test_can_create_task_category(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/task-categories', [
            'name' => 'Срочное',
            'color' => '#3B82F6',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Срочное')
            ->assertJsonPath('color', '#3B82F6')
            ->assertJsonPath('is_family', false);
    }

    public function test_can_update_task_category(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::create([
            'user_id' => $user->id,
            'name' => 'Старое',
            'color' => '#3B82F6',
        ]);

        $response = $this->actingAs($user)->putJson("/api/task-categories/{$category->id}", [
            'name' => 'Новое название',
            'color' => '#EF4444',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Новое название')
            ->assertJsonPath('color', '#EF4444');
    }

    public function test_cannot_delete_task_category_if_in_use(): void
    {
        $user = User::factory()->create();
        $category = TaskCategory::create([
            'user_id' => $user->id, 'name' => 'Работа',
        ]);

        // Создаём задачу с этой категорией
        Task::create([
            'user_id' => $user->id,
            'task_category_id' => $category->id,
            'title' => 'Тестовая задача',
            'description' => 'Описание',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => now()->addDay(),
        ]);

        $response = $this->actingAs($user)->deleteJson("/api/task-categories/{$category->id}");

        $response->assertStatus(400)
            ->assertJsonPath('message', 'Нельзя удалить категорию, которая используется в задачах.');
    }

    // ========== UPDATE CATEGORY TESTS ==========

    public function test_can_update_expense_category(): void
    {
        $user = User::factory()->create();
        $category = \App\Models\ExpenseCategory::create([
            'user_id' => $user->id,
            'name' => 'Старое название',
            'icon' => '🍕',
            'color' => '#EF4444',
        ]);

        $response = $this->actingAs($user)->putJson("/api/expense-categories/{$category->id}", [
            'name' => 'Новое название',
            'icon' => '🍔',
            'color' => '#F59E0B',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Новое название')
            ->assertJsonPath('icon', '🍔')
            ->assertJsonPath('color', '#F59E0B');
    }

    public function test_cannot_update_other_users_expense_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $category = \App\Models\ExpenseCategory::create([
            'user_id' => $owner->id,
            'name' => 'Чужая категория',
            'icon' => '🍕',
            'color' => '#EF4444',
        ]);

        $response = $this->actingAs($intruder)->putJson("/api/expense-categories/{$category->id}", [
            'name' => 'Попытка изменения',
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );
    }

    public function test_can_delete_expense_category(): void
    {
        $user = User::factory()->create();
        $category = \App\Models\ExpenseCategory::create([
            'user_id' => $user->id,
            'name' => 'Удалить меня',
            'icon' => '🍕',
            'color' => '#EF4444',
        ]);

        $response = $this->actingAs($user)->deleteJson("/api/expense-categories/{$category->id}");

        $this->assertTrue(
            in_array($response->status(), [200, 204, 404]),
            "Ожидался статус 200, 204 или 404, получен: " . $response->status()
        );

        $this->assertNull(\App\Models\ExpenseCategory::find($category->id));
    }

    public function test_cannot_delete_other_users_expense_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $category = \App\Models\ExpenseCategory::create([
            'user_id' => $owner->id,
            'name' => 'Чужая категория',
            'icon' => '🍕',
            'color' => '#EF4444',
        ]);

        $response = $this->actingAs($intruder)->deleteJson("/api/expense-categories/{$category->id}");

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );

        $this->assertNotNull(\App\Models\ExpenseCategory::find($category->id));
    }

    // ========== INCOME CATEGORY ACCESS CONTROL ==========

    public function test_cannot_update_other_users_income_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = \App\Models\IncomeCategory::create([
            'user_id' => $owner->id, 'name' => 'Чужая', 'icon' => '💰', 'color' => '#10B981',
        ]);

        $response = $this->actingAs($intruder)->putJson("/api/income-categories/{$category->id}", [
            'name' => 'Попытка изменения',
        ]);

        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_cannot_delete_other_users_income_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = \App\Models\IncomeCategory::create([
            'user_id' => $owner->id, 'name' => 'Чужая', 'icon' => '💰', 'color' => '#10B981',
        ]);

        $response = $this->actingAs($intruder)->deleteJson("/api/income-categories/{$category->id}");

        $this->assertTrue(in_array($response->status(), [403, 404]));
        $this->assertNotNull(\App\Models\IncomeCategory::find($category->id));
    }

    // ========== SHOPPING CATEGORY ACCESS CONTROL ==========

    public function test_cannot_update_other_users_shopping_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = \App\Models\ShoppingCategory::create([
            'user_id' => $owner->id, 'name' => 'Чужая', 'icon' => '🛒', 'color' => '#8B5CF6',
        ]);

        $response = $this->actingAs($intruder)->putJson("/api/shopping-categories/{$category->id}", [
            'name' => 'Попытка изменения',
        ]);

        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_cannot_delete_other_users_shopping_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = \App\Models\ShoppingCategory::create([
            'user_id' => $owner->id, 'name' => 'Чужая', 'icon' => '🛒', 'color' => '#8B5CF6',
        ]);

        $response = $this->actingAs($intruder)->deleteJson("/api/shopping-categories/{$category->id}");

        $this->assertTrue(in_array($response->status(), [403, 404]));
        $this->assertNotNull(\App\Models\ShoppingCategory::find($category->id));
    }

    // ========== TASK CATEGORY ACCESS CONTROL ==========

    public function test_cannot_update_other_users_task_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = \App\Models\TaskCategory::create([
            'user_id' => $owner->id, 'name' => 'Чужая', 'color' => '#3B82F6',
        ]);

        $response = $this->actingAs($intruder)->putJson("/api/task-categories/{$category->id}", [
            'name' => 'Попытка изменения',
        ]);

        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_cannot_delete_other_users_task_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $category = \App\Models\TaskCategory::create([
            'user_id' => $owner->id, 'name' => 'Чужая', 'color' => '#3B82F6',
        ]);

        $response = $this->actingAs($intruder)->deleteJson("/api/task-categories/{$category->id}");

        $this->assertTrue(in_array($response->status(), [403, 404]));
        $this->assertNotNull(\App\Models\TaskCategory::find($category->id));
    }
}
