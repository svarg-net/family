<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_new_account(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/accounts', [
            'name' => 'Тинькофф Black',
            'type' => 'bank',
            'balance' => 15000.50,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Тинькофф Black')
            ->assertJsonPath('data.type', 'bank')
            ->assertJsonPath('data.balance', '15 000.50 RUB');

        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'name' => 'Тинькофф Black',
        ]);
    }

    public function test_can_create_account_with_negative_balance(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/accounts', [
            'name' => 'Кредитка с долгом',
            'type' => 'credit', // Для кредитного счета отрицательный баланс логичен
            'balance' => -5000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'credit');

        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'name' => 'Кредитка с долгом',
            'type' => 'credit',
        ]);
    }

    // ========== GET ACCOUNTS ==========

    public function test_can_get_user_accounts_list(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Account::create([
            'user_id' => $user->id,
            'name' => 'Личный счёт',
            'type' => 'bank',
            'balance' => 5000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        Account::create([
            'user_id' => $otherUser->id,
            'name' => 'Чужой счёт',
            'type' => 'bank',
            'balance' => 9000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/accounts');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Личный счёт');
    }

    public function test_can_get_single_account(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Основной счёт',
            'type' => 'bank',
            'balance' => 12000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->getJson("/api/v1/accounts/{$account->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $account->id)
            ->assertJsonPath('data.name', 'Основной счёт');
    }

    // ========== UPDATE ACCOUNT ==========

    public function test_can_update_account_name(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Старое название',
            'type' => 'bank',
            'balance' => 10000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->putJson("/api/v1/accounts/{$account->id}", [
            'name' => 'Новое название',
            'type' => 'bank',
            'balance' => 10000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Новое название');
    }

    public function test_cannot_update_other_users_account(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $account = Account::create([
            'user_id' => $owner->id,
            'name' => 'Чужой счёт',
            'type' => 'bank',
            'balance' => 10000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($intruder)->putJson("/api/v1/accounts/{$account->id}", [
            'name' => 'Попытка изменения',
            'type' => 'bank',
            'balance' => 10000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            'Ожидался статус 403 или 404, получен: ' . $response->status()
        );
    }

    // ========== DELETE ACCOUNT ==========

    public function test_can_delete_own_account(): void
    {
        $user = User::factory()->create();
        $account = Account::create([
            'user_id' => $user->id,
            'name' => 'Удалить меня',
            'type' => 'bank',
            'balance' => 10000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($user)->deleteJson("/api/v1/accounts/{$account->id}");

        $this->assertTrue(
            in_array($response->status(), [200, 204, 404]),
            'Ожидался статус 200, 204 или 404, получен: ' . $response->status()
        );

        $this->assertNull(Account::find($account->id));
    }

    public function test_cannot_delete_other_users_account(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $account = Account::create([
            'user_id' => $owner->id,
            'name' => 'Чужой счёт',
            'type' => 'bank',
            'balance' => 10000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response = $this->actingAs($intruder)->deleteJson("/api/v1/accounts/{$account->id}");

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            'Ожидался статус 403 или 404, получен: ' . $response->status()
        );

        $this->assertNotNull(Account::find($account->id));
    }

    public function test_family_member_can_view_shared_family_account(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $family = Family::create([
            'name' => 'Семья',
            'owner_id' => $owner->id,
            'invite_code' => 'FAM1234567',
        ]);
        $family->members()->attach($owner->id, ['role' => 'owner']);
        $family->members()->attach($member->id, ['role' => 'member']);

        $sharedAccount = Account::create([
            'user_id' => $owner->id,
            'family_id' => $family->id,
            'name' => 'Общий бюджет',
            'type' => 'bank',
            'balance' => 50000,
            'currency' => 'RUB',
            'visibility' => 'family',
        ]);

        // Участник видит семейный счёт в общем списке и при фильтрации по family_id
        $this->actingAs($member)
            ->getJson("/api/v1/accounts?family_id={$family->id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Общий бюджет');

        // Участник может открыть карточку семейного счёта
        $this->actingAs($member)
            ->getJson("/api/v1/accounts/{$sharedAccount->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $sharedAccount->id);
    }

    public function test_stranger_cannot_view_other_family_accounts_via_family_id_filter(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $family = Family::create([
            'name' => 'Чужая семья',
            'owner_id' => $owner->id,
            'invite_code' => 'STR1234567',
        ]);
        $family->members()->attach($owner->id, ['role' => 'owner']);

        $sharedAccount = Account::create([
            'user_id' => $owner->id,
            'family_id' => $family->id,
            'name' => 'Секретный счёт семьи',
            'type' => 'bank',
            'balance' => 100000,
            'currency' => 'RUB',
            'visibility' => 'family',
        ]);

        // Перебор чужого family_id возвращает пустой список
        $this->actingAs($stranger)
            ->getJson("/api/v1/accounts?family_id={$family->id}")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        // Прямой доступ по ID чужого семейного счёта запрещён (403)
        $this->actingAs($stranger)
            ->getJson("/api/v1/accounts/{$sharedAccount->id}")
            ->assertStatus(403);
    }
}
