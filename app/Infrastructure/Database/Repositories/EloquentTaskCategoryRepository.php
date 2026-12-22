<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Repositories;

use App\Domain\TaskCategory\Contracts\TaskCategoryRepositoryInterface;
use App\Models\TaskCategory;
use Illuminate\Support\Collection;

final class EloquentTaskCategoryRepository implements TaskCategoryRepositoryInterface
{
    public function __construct(
        private TaskCategory $model
    ) {}

    public function create(array $data): TaskCategory
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?TaskCategory
    {
        return $this->model->query()->find($id);
    }

    public function getForUser(?int $userId, ?int $familyId = null): Collection
    {
        $query = $this->model->query();

        $query->where(function ($q) use ($userId, $familyId) {
            if ($familyId) {
                $q->where('family_id', $familyId);
            }
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
        });

        return $query->orderBy('name')->get();
    }

    public function update(TaskCategory $category, array $data): TaskCategory
    {
        $category->update($data);
        return $category->refresh();
    }

    public function delete(TaskCategory $category): bool
    {
        return (bool) $category->delete();
    }
}
