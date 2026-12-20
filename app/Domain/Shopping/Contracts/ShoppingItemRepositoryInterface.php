<?php

declare(strict_types=1);

namespace App\Domain\Shopping\Contracts;

use App\Models\ShoppingItem;
use Illuminate\Support\Collection;

interface ShoppingItemRepositoryInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): ShoppingItem;

    public function findById(int $id): ?ShoppingItem;

    /**
     * @return Collection<int, ShoppingItem>
     */
    public function getByList(int $listId, ?bool $isBought = null): Collection;

    /**
     * @param array<string, mixed> $data
     */
    public function update(ShoppingItem $item, array $data): ShoppingItem;

    public function delete(ShoppingItem $item): bool;

    public function toggleChecked(ShoppingItem $item, int $userId): ShoppingItem;
}
