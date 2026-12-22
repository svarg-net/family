<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Repositories;

use App\Domain\IncomeCategory\Contracts\IncomeCategoryRepositoryInterface;
use App\Models\IncomeCategory;
use Illuminate\Support\Collection;

final class EloquentIncomeCategoryRepository implements IncomeCategoryRepositoryInterface
{
    public function __construct(
        private IncomeCategory $model
    ) {}

    public function create(array $data): IncomeCategory
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?IncomeCategory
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

    public function update(IncomeCategory $category, array $data): IncomeCategory
    {
        $category->update($data);
        return $category->refresh();
    }

    public function delete(IncomeCategory $category): bool
    {
        return (bool) $category->delete();
    }
}
