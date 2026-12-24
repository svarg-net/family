<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resources;

use App\Application\Budget\DTOs\BudgetCategoryStatusData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BudgetCategoryStatusData
 *
 * @property-read int $categoryId
 * @property-read string $name
 * @property-read string|null $icon
 * @property-read string|null $color
 * @property-read float $budget
 * @property-read float $spent
 * @property-read float $remaining
 * @property-read float $percentage
 * @property-read bool $isOverBudget
 */
final class BudgetStatusResource extends JsonResource
{
    /**
     * @return array{
     *     category_id: int,
     *     name: string,
     *     icon: string|null,
     *     color: string|null,
     *     budget: float,
     *     spent: float,
     *     remaining: float,
     *     percentage: float,
     *     is_over_budget: bool
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'category_id' => $this->categoryId,
            'name' => $this->name,
            'icon' => $this->icon,
            'color' => $this->color,
            'budget' => $this->budget,
            'spent' => $this->spent,
            'remaining' => $this->remaining,
            'percentage' => $this->percentage,
            'is_over_budget' => $this->isOverBudget,
        ];
    }
}
