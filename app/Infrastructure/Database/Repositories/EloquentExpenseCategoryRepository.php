<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Repositories;

use App\Domain\ExpenseCategory\Contracts\ExpenseCategoryRepositoryInterface;
use App\Models\ExpenseCategory;
use Illuminate\Support\Collection;

final class EloquentExpenseCategoryRepository implements ExpenseCategoryRepositoryInterface
{
    public function __construct(
        private ExpenseCategory $model
    ) {}

    public function create(array $data): ExpenseCategory
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?ExpenseCategory
    {
        return $this->model->query()->find($id);
    }

    public function getForUser(?int $userId, ?int $familyId = null, bool $includeSystem = true): Collection
    {
        $query = $this->model->query();

        $query->where(function ($q) use ($userId, $familyId, $includeSystem) {
            if ($familyId) {
                $q->where('family_id', $familyId);
            }
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
            if ($includeSystem) {
                $q->orWhere('is_system', true);
            }
        });

        return $query->orderBy('sort_order')->orderBy('name')->get();
    }

    public function update(ExpenseCategory $category, array $data): ExpenseCategory
    {
        $category->update($data);
        return $category->refresh();
    }

    public function delete(ExpenseCategory $category): bool
    {
        return (bool) $category->delete();
    }
}
