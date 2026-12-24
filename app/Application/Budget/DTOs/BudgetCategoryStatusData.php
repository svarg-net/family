<?php

declare(strict_types=1);

namespace App\Application\Budget\DTOs;

final readonly class BudgetCategoryStatusData
{
    public function __construct(
        public int $categoryId,
        public string $name,
        public ?string $icon,
        public ?string $color,
        public float $budget,
        public float $spent,
        public float $remaining,
        public float $percentage,
        public bool $isOverBudget,
    ) {}
}
