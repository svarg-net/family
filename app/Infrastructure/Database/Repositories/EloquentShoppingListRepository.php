<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Repositories;

use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Models\ShoppingList;
use Illuminate\Support\Collection;

final class EloquentShoppingListRepository implements ShoppingListRepositoryInterface
{
    public function __construct(
        private ShoppingList $model
    ) {}

    public function create(array $data): ShoppingList
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?ShoppingList
    {
        return $this->model->query()->find($id);
    }

    public function getByFamily(int $familyId, bool $activeOnly = true): Collection
    {
        $query = $this->model->query()->where('family_id', $familyId);

        if ($activeOnly) {
            $query->where('status', 'active');
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function getByUser(int $userId, bool $activeOnly = true): Collection
    {
        $query = $this->model->query()
            ->where('user_id', $userId)
            ->where('visibility', 'private');

        if ($activeOnly) {
            $query->where('status', 'active');
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function update(ShoppingList $list, array $data): ShoppingList
    {
        $list->update($data);
        return $list->fresh();
    }

    public function delete(ShoppingList $list): bool
    {
        return (bool) $list->delete();
    }
}
