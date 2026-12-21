<?php

declare(strict_types=1);

namespace App\Domain\Shopping\Services;

use App\Domain\Shopping\Enums\ShoppingListEventType;
use App\Models\ShoppingListEvent;
use App\Models\User;

final readonly class ShoppingListEventLogger
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function log(
        int $listId,
        User $user,
        ShoppingListEventType $eventType,
        string $description,
        ?array $metadata = null
    ): ShoppingListEvent {
        return ShoppingListEvent::create([
            'shopping_list_id' => $listId,
            'user_id' => $user->id,
            'event_type' => $eventType->value,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
