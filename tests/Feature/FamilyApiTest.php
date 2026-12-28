<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FamilyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_user_families_list(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $myFamily = Family::create([
            'name' => 'Моя семья',
            'owner_id' => $user->id,
            'invite_code' => 'MYFAM12345',
        ]);
        $myFamily->members()->attach($user->id, ['role' => 'owner']);

        $otherFamily = Family::create([
            'name' => 'Чужая семья',
            'owner_id' => $otherUser->id,
            'invite_code' => 'OTH1234567',
        ]);
        $otherFamily->members()->attach($otherUser->id, ['role' => 'owner']);

        $response = $this->actingAs($user)->getJson('/api/v1/families');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Моя семья')
            ->assertJsonPath('data.0.members_count', 1);
    }


    public function test_can_create_family_and_become_owner(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/families', [
            'name' => 'Семья Ивановых',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Семья Ивановых');

        $this->assertDatabaseHas('families', [
            'name' => 'Семья Ивановых',
        ]);

        // Проверяем, что создатель автоматически стал владельцем (owner)
        $family = Family::where('name', 'Семья Ивановых')->first();
        $this->assertNotNull($family);
        $this->assertEquals($user->id, $family->owner_id);
    }

    // ========== UPDATE FAMILY ==========

    public function test_owner_can_update_family_name(): void
    {
        $user = User::factory()->create();
        $family = Family::create([
            'name' => 'Старое имя',
            'owner_id' => $user->id,
            'invite_code' => 'ABC123',
        ]);
        $family->members()->attach($user->id, ['role' => 'owner']);

        $response = $this->actingAs($user)->putJson("/api/v1/families/{$family->id}", [
            'name' => 'Новое имя семьи',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Новое имя семьи');
    }

    public function test_non_owner_cannot_update_family(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $family = Family::create([
            'name' => 'Семья',
            'owner_id' => $owner->id,
            'invite_code' => 'ABC123',
        ]);
        $family->members()->attach($owner->id, ['role' => 'owner']);
        $family->members()->attach($member->id, ['role' => 'member']);

        $response = $this->actingAs($member)->putJson("/api/v1/families/{$family->id}", [
            'name' => 'Попытка изменения',
        ]);

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );
    }

    // ========== JOIN FAMILY ==========

    public function test_user_can_join_family_with_invite_code(): void
    {
        $owner = User::factory()->create();
        $newMember = User::factory()->create();
        $family = Family::create([
            'name' => 'Семья',
            'owner_id' => $owner->id,
            'invite_code' => 'FAMILY2026',
        ]);
        $family->members()->attach($owner->id, ['role' => 'owner']);

        $response = $this->actingAs($newMember)->postJson('/api/v1/families/join', [
            'invite_code' => 'FAMILY2026',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('family_user', [
            'family_id' => $family->id,
            'user_id' => $newMember->id,
        ]);
    }

    public function test_cannot_join_family_with_invalid_code(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/families/join', [
            'invite_code' => 'WRONG_CODE',
        ]);

        $response->assertStatus(422);
    }

    // ========== REMOVE MEMBER ==========

    public function test_owner_can_remove_member_from_family(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $family = Family::create([
            'name' => 'Семья',
            'owner_id' => $owner->id,
            'invite_code' => 'ABC123',
        ]);
        $family->members()->attach($owner->id, ['role' => 'owner']);
        $family->members()->attach($member->id, ['role' => 'member']);

        $response = $this->actingAs($owner)->deleteJson(
            "/api/v1/families/{$family->id}/members/{$member->id}"
        );

        $response->assertStatus(200);

        $this->assertDatabaseMissing('family_user', [
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_non_owner_cannot_remove_member(): void
    {
        $owner = User::factory()->create();
        $member1 = User::factory()->create();
        $member2 = User::factory()->create();
        $family = Family::create([
            'name' => 'Семья',
            'owner_id' => $owner->id,
            'invite_code' => 'ABC123',
        ]);
        $family->members()->attach($owner->id, ['role' => 'owner']);
        $family->members()->attach($member1->id, ['role' => 'member']);
        $family->members()->attach($member2->id, ['role' => 'member']);

        $response = $this->actingAs($member1)->deleteJson(
            "/api/v1/families/{$family->id}/members/{$member2->id}"
        );

        $this->assertTrue(
            in_array($response->status(), [403, 404]),
            "Ожидался статус 403 или 404, получен: " . $response->status()
        );
    }

    public function test_cannot_remove_owner_from_family(): void
    {
        $owner = User::factory()->create();
        $family = Family::create([
            'name' => 'Семья',
            'owner_id' => $owner->id,
            'invite_code' => 'ABC123',
        ]);
        $family->members()->attach($owner->id, ['role' => 'owner']);

        $response = $this->actingAs($owner)->deleteJson("/api/v1/families/{$family->id}/members/{$owner->id}");

        $this->assertTrue(
            in_array($response->status(), [400, 403, 422]),
            "Ожидался статус 400, 403 или 422, получен: " . $response->status()
        );
    }
}
