<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ShoppingItem
 */
final class ShoppingItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit,
            'estimated_price' => $this->estimated_price !== null ? (float) $this->estimated_price : null,
            'actual_price' => $this->actual_price !== null ? (float) $this->actual_price : null,
            'is_bought' => $this->is_bought,
            'priority' => $this->priority,
            'category' => $this->shoppingCategory ? [
                'id' => $this->shoppingCategory->id,
                'name' => $this->shoppingCategory->name,
            ] : null,
            'added_by' => $this->addedBy ? [
                'id' => $this->addedBy->id,
                'name' => $this->addedBy->name,
            ] : null,
            'bought_by' => $this->boughtBy ? [
                'id' => $this->boughtBy->id,
                'name' => $this->boughtBy->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
