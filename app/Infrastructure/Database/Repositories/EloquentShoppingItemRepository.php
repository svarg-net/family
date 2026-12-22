<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Repositories;

use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Models\ShoppingItem;
use Illuminate\Support\Collection;

final class EloquentShoppingItemRepository implements ShoppingItemRepositoryInterface
{
    public function __construct(
        private ShoppingItem $model
    ) {}

    public function create(array $data): ShoppingItem
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?ShoppingItem
    {
        return $this->model->query()->find($id);
    }

    public function getByList(int $listId, ?bool $isBought = null): Collection
    {
        $query = $this->model->query()->where('shopping_list_id', $listId);

        if ($isBought !== null) {
            $query->where('is_bought', $isBought);
        }

        return $query->orderBy('priority', 'desc')->orderBy('created_at', 'asc')->get();
    }

    public function update(ShoppingItem $item, array $data): ShoppingItem
    {
        $item->update($data);
        return $item->refresh();
    }

    public function delete(ShoppingItem $item): bool
    {
        return (bool) $item->delete();
    }

    public function toggleChecked(ShoppingItem $item, int $userId): ShoppingItem
    {
        $item->update([
            'is_bought' => !$item->is_bought,
            'bought_by' => $item->is_bought ? null : $userId,
        ]);

        return $item->refresh();
    }
}
