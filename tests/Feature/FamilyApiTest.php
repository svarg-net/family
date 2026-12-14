<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FamilyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_family_and_become_owner(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/families', [
            'name' => 'Семья Ивановых',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('name', 'Семья Ивановых');

        $this->assertDatabaseHas('families', [
            'name' => 'Семья Ивановых',
        ]);

        // Проверяем, что создатель автоматически стал владельцем (owner)
        $family = Family::where('name', 'Семья Ивановых')->first();
        $this->assertEquals($user->id, $family->owner_id);
    }
}
