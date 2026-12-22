<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Repositories;

use App\Domain\ShoppingCategory\Contracts\ShoppingCategoryRepositoryInterface;
use App\Models\ShoppingCategory;
use Illuminate\Support\Collection;

final class EloquentShoppingCategoryRepository implements ShoppingCategoryRepositoryInterface
{
    public function __construct(
        private ShoppingCategory $model
    ) {}

    public function create(array $data): ShoppingCategory
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?ShoppingCategory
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

        return $query->orderBy('sort_order')->orderBy('name')->get();
    }

    public function update(ShoppingCategory $category, array $data): ShoppingCategory
    {
        $category->update($data);
        return $category->refresh();
    }

    public function delete(ShoppingCategory $category): bool
    {
        return (bool) $category->delete();
    }
}
