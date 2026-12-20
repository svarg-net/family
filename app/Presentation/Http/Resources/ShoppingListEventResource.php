<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resources;

use App\Domain\Shopping\Enums\ShoppingListEventType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ShoppingListEvent
 */
final class ShoppingListEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $eventType = ShoppingListEventType::from($this->event_type);

        return [
            'id' => $this->id,
            'type' => $this->event_type,
            'label' => $eventType->label(),
            'color' => $eventType->color(),
            'description' => $this->description,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
