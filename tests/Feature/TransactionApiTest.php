<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\ExpenseCategory;
use App\Models\IncomeCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_expense_transaction_and_update_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Основной', 'type' => 'bank',
            'balance' => 10000.00, 'currency' => 'RUB',
        ]);
        $category = ExpenseCategory::create([
            'user_id' => $user->id, 'name' => 'Еда', 'monthly_budget' => 5000,
        ]);

        $response = $this->actingAs($user)->postJson('/api/transactions', [
            'title' => 'Обед', 'amount' => 1500.00, 'currency' => 'RUB',
            'type' => 'expense', 'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('type', 'expense')
            ->assertJsonPath('amount', '1500.00')
            ->assertJsonPath('expense_category.name', 'Еда');

        $this->assertEquals(8500.00, $account->refresh()->balance->amount());
    }

    public function test_cannot_create_expense_with_income_category(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Счёт', 'type' => 'bank',
            'balance' => 1000, 'currency' => 'RUB',
        ]);
        $incomeCategory = IncomeCategory::create(['user_id' => $user->id, 'name' => 'Зарплата']);

        $response = $this->actingAs($user)->postJson('/api/transactions', [
            'title' => 'Ошибка', 'amount' => 100, 'currency' => 'RUB',
            'type' => 'expense', 'account_id' => $account->id,
            'income_category_id' => $incomeCategory->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['income_category_id']);
    }

    // 🆕 НОВЫЕ ТЕСТЫ:

    public function test_can_create_income_transaction(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Зарплатный', 'type' => 'bank',
            'balance' => 0, 'currency' => 'RUB',
        ]);
        $category = IncomeCategory::create(['user_id' => $user->id, 'name' => 'Зарплата']);

        $response = $this->actingAs($user)->postJson('/api/transactions', [
            'title' => 'Зарплата за декабрь', 'amount' => 100000.00, 'currency' => 'RUB',
            'type' => 'income', 'account_id' => $account->id,
            'income_category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('type', 'income')
            ->assertJsonPath('income_category.name', 'Зарплата');

        $this->assertEquals(100000.00, $account->refresh()->balance->amount());
    }

    public function test_can_create_transfer_between_accounts(): void
    {
        $user = User::factory()->create();
        $source = Account::create([
            'user_id' => $user->id, 'name' => 'Дебетовая', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB',
        ]);
        $target = Account::create([
            'user_id' => $user->id, 'name' => 'Накопительный', 'type' => 'savings',
            'balance' => 5000, 'currency' => 'RUB',
        ]);

        $response = $this->actingAs($user)->postJson('/api/transactions', [
            'title' => 'Перевод в копилку', 'amount' => 3000, 'currency' => 'RUB',
            'type' => 'transfer',
            'account_id' => $source->id,
            'transfer_to_account_id' => $target->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertStatus(201)->assertJsonPath('type', 'transfer');

        // Проверяем, что балансы обновились у обоих счетов
        $this->assertEquals(7000.00, $source->refresh()->balance->amount());
        $this->assertEquals(8000.00, $target->refresh()->balance->amount());
    }

    public function test_cannot_transfer_to_same_account(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Счёт', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB',
        ]);

        $response = $this->actingAs($user)->postJson('/api/transactions', [
            'title' => 'Ошибка', 'amount' => 100, 'currency' => 'RUB',
            'type' => 'transfer',
            'account_id' => $account->id,
            'transfer_to_account_id' => $account->id, // ❌ Тот же счёт!
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['transfer_to_account_id']);
    }

    public function test_cannot_expense_more_than_balance_for_cash_account(): void
    {
        $user = User::factory()->create();
        // Наличные не могут уйти в минус
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Наличные', 'type' => 'cash',
            'balance' => 500, 'currency' => 'RUB',
        ]);
        $category = ExpenseCategory::create(['user_id' => $user->id, 'name' => 'Еда']);

        $response = $this->actingAs($user)->postJson('/api/transactions', [
            'title' => 'Слишком дорого', 'amount' => 1000, 'currency' => 'RUB',
            'type' => 'expense', 'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertStatus(400); // Ожидаем ошибку "не может иметь отрицательный баланс"
    }

    public function test_can_update_transaction_and_recalculate_balances(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Счёт', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB',
        ]);
        $category = ExpenseCategory::create(['user_id' => $user->id, 'name' => 'Еда']);

        // Создаём транзакцию на 1000
        $transaction = Transaction::create([
            'user_id' => $user->id, 'account_id' => $account->id,
            'expense_category_id' => $category->id, 'type' => 'expense',
            'amount' => 1000, 'currency' => 'RUB', 'title' => 'Старая',
            'transaction_date' => now(),
        ]);
        $account->update(['balance' => 9000]); // Баланс после создания

        // Обновляем сумму на 2000
        $response = $this->actingAs($user)->putJson("/api/transactions/{$transaction->id}", [
            'amount' => 2000, 'currency' => 'RUB',
        ]);

        $response->assertStatus(200);
        // Баланс должен уменьшиться ещё на 1000 (разница между старой и новой суммой)
        $this->assertEquals(8000.00, $account->refresh()->balance->amount());
    }

    public function test_can_delete_transaction_and_rollback_balance(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Счёт', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB',
        ]);
        $category = ExpenseCategory::create(['user_id' => $user->id, 'name' => 'Еда']);

        $transaction = Transaction::create([
            'user_id' => $user->id, 'account_id' => $account->id,
            'expense_category_id' => $category->id, 'type' => 'expense',
            'amount' => 3000, 'currency' => 'RUB', 'title' => 'Покупка',
            'transaction_date' => now(),
        ]);
        $account->update(['balance' => 7000]);

        $response = $this->actingAs($user)->deleteJson("/api/transactions/{$transaction->id}");

        $response->assertStatus(200);
        // Баланс должен вернуться к 10000
        $this->assertEquals(10000.00, $account->refresh()->balance->amount());
        $this->assertNull(Transaction::find($transaction->id));
    }

    public function test_idempotency_prevents_duplicate_transactions(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Основной', 'type' => 'bank',
            'balance' => 10000.00, 'currency' => 'RUB',
        ]);
        $category = ExpenseCategory::create(['user_id' => $user->id, 'name' => 'Еда']);
        $idempotencyKey = Str::uuid()->toString();

        $payload = [
            'title' => 'Обед', 'amount' => 1500.00, 'currency' => 'RUB',
            'type' => 'expense', 'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
            'idempotency_key' => $idempotencyKey,
        ];

        // 1. Первый запрос создаёт транзакцию
        $response1 = $this->actingAs($user)->postJson('/api/transactions', $payload);
        $response1->assertStatus(201);
        $this->assertEquals(8500.00, $account->refresh()->balance->amount());

        // 2. Второй запрос с тем же ключом НЕ создаёт новую транзакцию и НЕ списывает деньги снова
        $response2 = $this->actingAs($user)->postJson('/api/transactions', $payload);
        $response2->assertStatus(201); // Или 200, в зависимости от реализации возврата существующей

        // Баланс должен остаться 8500, а не 7000
        $this->assertEquals(8500.00, $account->refresh()->balance->amount());
        $this->assertEquals(1, Transaction::where('user_id', $user->id)->count());
    }

    public function test_duplicate_fiscal_fingerprint_returns_409(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Основной', 'type' => 'bank',
            'balance' => 10000.00, 'currency' => 'RUB',
        ]);
        $category = ExpenseCategory::create(['user_id' => $user->id, 'name' => 'Еда']);
        $fingerprint = 'fn-999-unique-check';

        $payload = [
            'title' => 'Покупка', 'amount' => 500.00, 'currency' => 'RUB',
            'type' => 'expense', 'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
            'fiscal_fingerprint' => $fingerprint,
        ];

        // 1. Первый чек проходит успешно
        $this->actingAs($user)->postJson('/api/transactions', $payload)->assertStatus(201);

        // 2. Второй чек с тем же отпечатком должен вернуть 409 Conflict
        $response = $this->actingAs($user)->postJson('/api/transactions', $payload);

        $response->assertStatus(409)
            ->assertJsonPath('message', 'Этот чек уже был добавлен в бюджет ранее.');
    }

    // ========== SHOW TRANSACTION ==========

    public function test_can_get_single_transaction(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id, 'name' => 'Основной', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB', 'visibility' => 'private',
        ]);
        $category = \App\Models\ExpenseCategory::create(['user_id' => $user->id, 'name' => 'Еда']);

        $transaction = \App\Models\Transaction::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'type' => 'expense',
            'amount' => 500,
            'currency' => 'RUB',
            'title' => 'Обед',
            'transaction_date' => now(),
        ]);

        $response = $this->actingAs($user)->getJson("/api/transactions/{$transaction->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['title' => 'Обед']);
    }

    public function test_cannot_get_other_users_transaction(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $account = Account::create([
            'user_id' => $owner->id, 'name' => 'Основной', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB', 'visibility' => 'private',
        ]);
        $category = \App\Models\ExpenseCategory::create(['user_id' => $owner->id, 'name' => 'Еда']);

        $transaction = \App\Models\Transaction::create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'type' => 'expense',
            'amount' => 500,
            'currency' => 'RUB',
            'title' => 'Чужая транзакция',
            'transaction_date' => now(),
        ]);

        $response = $this->actingAs($intruder)->getJson("/api/transactions/{$transaction->id}");

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );
    }

    // ========== ACCESS CONTROL ==========

    public function test_cannot_update_other_users_transaction(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $account = Account::create([
            'user_id' => $owner->id, 'name' => 'Основной', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB', 'visibility' => 'private',
        ]);
        $category = \App\Models\ExpenseCategory::create(['user_id' => $owner->id, 'name' => 'Еда']);

        $transaction = \App\Models\Transaction::create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'type' => 'expense',
            'amount' => 500,
            'currency' => 'RUB',
            'title' => 'Чужая транзакция',
            'transaction_date' => now(),
        ]);

        $response = $this->actingAs($intruder)->putJson("/api/transactions/{$transaction->id}", [
            'title' => 'Попытка изменения',
            'amount' => 1000,
            'currency' => 'RUB',
            'type' => 'expense',
            'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'title' => 'Чужая транзакция',
            'amount' => 500,
        ]);
    }

    public function test_cannot_delete_other_users_transaction(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $account = Account::create([
            'user_id' => $owner->id, 'name' => 'Основной', 'type' => 'bank',
            'balance' => 10000, 'currency' => 'RUB', 'visibility' => 'private',
        ]);
        $category = \App\Models\ExpenseCategory::create(['user_id' => $owner->id, 'name' => 'Еда']);

        $transaction = \App\Models\Transaction::create([
            'user_id' => $owner->id,
            'account_id' => $account->id,
            'expense_category_id' => $category->id,
            'type' => 'expense',
            'amount' => 500,
            'currency' => 'RUB',
            'title' => 'Чужая транзакция',
            'transaction_date' => now(),
        ]);

        $response = $this->actingAs($intruder)->deleteJson("/api/transactions/{$transaction->id}");

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );

        // Проверяем, что транзакция не удалена
        $this->assertNotNull(\App\Models\Transaction::find($transaction->id));
    }
}
