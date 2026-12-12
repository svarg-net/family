<?php

declare(strict_types=1);

namespace App\Domain\ExpenseCategory\Contracts;

use App\Models\ExpenseCategory;
use Illuminate\Support\Collection;

interface ExpenseCategoryRepositoryInterface
{
    public function create(array $data): ExpenseCategory;
    public function findById(int $id): ?ExpenseCategory;
    public function getForUser(?int $userId, ?int $familyId = null, bool $includeSystem = true): Collection;
    public function update(ExpenseCategory $category, array $data): ExpenseCategory;
    public function delete(ExpenseCategory $category): bool;
}
