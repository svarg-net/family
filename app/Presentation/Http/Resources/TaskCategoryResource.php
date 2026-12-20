<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\TaskCategory
 */
final class TaskCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'is_family' => $this->family_id !== null,
            'user' => $this->user_id ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null,
            'family' => $this->family ? [
                'id' => $this->family->id,
                'name' => $this->family->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
