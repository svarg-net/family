<?php

declare(strict_types=1);

namespace App\Domain\Shopping\Contracts;

use App\Models\ShoppingList;
use Illuminate\Support\Collection;

interface ShoppingListRepositoryInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): ShoppingList;

    public function findById(int $id): ?ShoppingList;

    /**
     * @return Collection<int, ShoppingList>
     */
    public function getByFamily(int $familyId, bool $activeOnly = true): Collection;

    /**
     * @return Collection<int, ShoppingList>
     */
    public function getByUser(int $userId, bool $activeOnly = true): Collection;

    /**
     * @param array<string, mixed> $data
     */
    public function update(ShoppingList $list, array $data): ShoppingList;

    public function delete(ShoppingList $list): bool;
}
