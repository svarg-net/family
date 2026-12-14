<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_new_account(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/accounts', [
            'name' => 'Тинькофф Black',
            'type' => 'bank',
            'balance' => 15000.50,
            'currency' => 'RUB',
            'visibility' => 'private'
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Тинькофф Black')
            ->assertJsonPath('type', 'bank')
            ->assertJsonPath('balance', '15 000.50 RUB');

        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'name' => 'Тинькофф Black',
        ]);
    }

    public function test_can_create_account_with_negative_balance(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/accounts', [
            'name' => 'Кредитка с долгом',
            'type' => 'credit', // Для кредитного счета отрицательный баланс логичен
            'balance' => -5000,
            'currency' => 'RUB',
            'visibility' => 'private',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('type', 'credit');

        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'name' => 'Кредитка с долгом',
            'type' => 'credit',
        ]);
    }
}
