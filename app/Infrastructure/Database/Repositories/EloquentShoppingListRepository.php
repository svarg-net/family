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
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): ShoppingList
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?ShoppingList
    {
        return $this->model->query()->find($id);
    }

    /**
     * @return Collection<int, ShoppingList>
     */
    public function getByFamily(int $familyId, bool $activeOnly = true): Collection
    {
        $query = $this->model->query()->where('family_id', $familyId);

        if ($activeOnly) {
            $query->where('status', 'active');
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * @return Collection<int, ShoppingList>
     */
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

    /**
     * @param array<string, mixed> $data
     */
    public function update(ShoppingList $list, array $data): ShoppingList
    {
        $list->update($data);

        $fresh = $list->fresh();

        if ($fresh === null) {
            throw new \RuntimeException('Shopping list not found after update');
        }

        return $fresh;
    }

    public function delete(ShoppingList $list): bool
    {
        return (bool)$list->delete();
    }
}
