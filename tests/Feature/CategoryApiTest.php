<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\ExpenseCategory;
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
}
