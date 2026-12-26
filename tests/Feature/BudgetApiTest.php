<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\ExpenseCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BudgetApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_status_shows_over_budget(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Счёт', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB',
        ]);
        $category = ExpenseCategory::create([
            'user_id' => $user->id, 'name' => 'Развлечения', 'monthly_budget' => 5000.00,
        ]);

        Transaction::create([
            'user_id' => $user->id, 'account_id' => $account->id,
            'expense_category_id' => $category->id, 'type' => 'expense',
            'amount' => 6000.00, 'currency' => 'RUB', 'title' => 'Концерт',
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($user)->getJson(
            '/api/v1/budgets/status?month=' . Carbon::now()->month . '&year=' . Carbon::now()->year
        );

        $response->assertStatus(200)
            ->assertJsonFragment([
                'category_id' => $category->id, 'budget' => 5000.0,
                'spent' => 6000.0, 'remaining' => 0.0,
                'percentage' => 120.0, 'is_over_budget' => true,
            ]);
    }

    // 🆕 НОВЫЕ ТЕСТЫ:

    public function test_budget_only_counts_transactions_in_selected_month(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Счёт', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB',
        ]);
        $category = ExpenseCategory::create([
            'user_id' => $user->id, 'name' => 'Еда', 'monthly_budget' => 10000,
        ]);

        // Транзакция в декабре
        Transaction::create([
            'user_id' => $user->id, 'account_id' => $account->id,
            'expense_category_id' => $category->id, 'type' => 'expense',
            'amount' => 5000, 'currency' => 'RUB', 'title' => 'Декабрь',
            'transaction_date' => '2026-12-15',
        ]);

        // Транзакция в ноябре (не должна учитываться!)
        Transaction::create([
            'user_id' => $user->id, 'account_id' => $account->id,
            'expense_category_id' => $category->id, 'type' => 'expense',
            'amount' => 3000, 'currency' => 'RUB', 'title' => 'Ноябрь',
            'transaction_date' => '2026-11-15',
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/budgets/status?month=12&year=2026');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'category_id' => $category->id,
                'spent' => 5000.0, // Только декабрьская транзакция!
            ]);
    }

    public function test_budget_validates_invalid_month(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/v1/budgets/status?month=13&year=2026');

        $response->assertStatus(400);
    }
}
