<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\IncomeCategory
 */
final class IncomeCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'icon' => $this->icon,
            'color' => $this->color,
            'parent_id' => $this->parent_id,
            'is_system' => $this->is_system,
            'sort_order' => $this->sort_order,
            'is_family' => $this->family_id !== null,
            'user' => $this->user_id ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null,
            'family' => $this->family ? [
                'id' => $this->family->id,
                'name' => $this->family->name,
            ] : null,
            'children_count' => $this->children()->count(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
