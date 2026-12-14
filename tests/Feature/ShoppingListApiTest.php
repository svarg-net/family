<?php

namespace Tests\Feature;

use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingListApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_list_and_add_item_with_history(): void
    {
        $user = User::factory()->create();

        $listResponse = $this->actingAs($user)->postJson('/api/shopping-lists', [
            'name' => 'Поход в магазин', 'visibility' => 'private',
        ]);
        $listResponse->assertStatus(201);
        $listId = $listResponse->json('id');

        $itemResponse = $this->actingAs($user)->postJson("/api/shopping-lists/{$listId}/items", [
            'name' => 'Молоко', 'quantity' => 2, 'unit' => 'шт',
        ]);
        $itemResponse->assertStatus(201);

        $historyResponse = $this->actingAs($user)->getJson("/api/shopping-lists/{$listId}/history");
        $historyResponse->assertStatus(200)
            ->assertJsonFragment(['type' => 'item_added', 'label' => 'Товар добавлен']);
    }

    // 🆕 НОВЫЕ ТЕСТЫ:

    public function test_can_toggle_item_checked_status(): void
    {
        $user = User::factory()->create();
        $list = ShoppingList::create([
            'user_id' => $user->id, 'name' => 'Тест', 'status' => 'active', 'visibility' => 'private',
        ]);
        $item = ShoppingItem::create([
            'shopping_list_id' => $list->id, 'name' => 'Хлеб',
            'quantity' => 1, 'is_bought' => false,
        ]);

        $response = $this->actingAs($user)->patchJson(
            "/api/shopping-lists/{$list->id}/items/{$item->id}/toggle"
        );

        $response->assertStatus(200);
        $this->assertTrue($item->fresh()->is_bought);

        // Переключаем обратно
        $this->actingAs($user)->patchJson(
            "/api/shopping-lists/{$list->id}/items/{$item->id}/toggle"
        );
        $this->assertFalse($item->fresh()->is_bought);
    }

    public function test_can_update_shopping_item(): void
    {
        $user = User::factory()->create();
        $list = ShoppingList::create([
            'user_id' => $user->id, 'name' => 'Тест', 'status' => 'active', 'visibility' => 'private',
        ]);
        $item = ShoppingItem::create([
            'shopping_list_id' => $list->id, 'name' => 'Молоко',
            'quantity' => 1, 'is_bought' => false,
        ]);

        $response = $this->actingAs($user)->putJson(
            "/api/shopping-lists/{$list->id}/items/{$item->id}",
            ['name' => 'Молоко 3.2%', 'quantity' => 2]
        );

        $response->assertStatus(200)
            ->assertJsonPath('name', 'Молоко 3.2%')
            ->assertJsonPath('quantity', 2);
    }

    public function test_can_delete_shopping_item(): void
    {
        $user = User::factory()->create();
        $list = ShoppingList::create([
            'user_id' => $user->id, 'name' => 'Тест', 'status' => 'active', 'visibility' => 'private',
        ]);
        $item = ShoppingItem::create([
            'shopping_list_id' => $list->id, 'name' => 'Хлеб',
            'quantity' => 1, 'is_bought' => false,
        ]);

        $response = $this->actingAs($user)->deleteJson(
            "/api/shopping-lists/{$list->id}/items/{$item->id}"
        );

        $response->assertStatus(200);
        $this->assertNull(ShoppingItem::find($item->id));
    }

    public function test_cannot_access_other_users_private_list(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $list = ShoppingList::create([
            'user_id' => $owner->id, 'name' => 'Личное',
            'status' => 'active', 'visibility' => 'private',
        ]);

        $response = $this->actingAs($intruder)->getJson("/api/shopping-lists/{$list->id}");

        $response->assertStatus(403);
    }
}
