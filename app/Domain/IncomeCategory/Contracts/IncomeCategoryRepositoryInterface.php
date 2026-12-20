<?php

declare(strict_types=1);

namespace App\Domain\IncomeCategory\Contracts;

use App\Models\IncomeCategory;
use Illuminate\Support\Collection;

interface IncomeCategoryRepositoryInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): IncomeCategory;

    public function findById(int $id): ?IncomeCategory;

    /**
     * @return Collection<int, IncomeCategory>
     */
    public function getForUser(?int $userId, ?int $familyId = null, bool $includeSystem = true): Collection;

    /**
     * @param array<string, mixed> $data
     */
    public function update(IncomeCategory $category, array $data): IncomeCategory;

    public function delete(IncomeCategory $category): bool;
}
