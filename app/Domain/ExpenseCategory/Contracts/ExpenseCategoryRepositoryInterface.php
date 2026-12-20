<?php

declare(strict_types=1);

namespace App\Domain\ExpenseCategory\Contracts;

use App\Models\ExpenseCategory;
use Illuminate\Support\Collection;

interface ExpenseCategoryRepositoryInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): ExpenseCategory;

    public function findById(int $id): ?ExpenseCategory;

    /**
     * @return Collection<int, ExpenseCategory>
     */
    public function getForUser(?int $userId, ?int $familyId = null, bool $includeSystem = true): Collection;

    /**
     * @param array<string, mixed> $data
     */
    public function update(ExpenseCategory $category, array $data): ExpenseCategory;

    public function delete(ExpenseCategory $category): bool;
}
