<?php

declare(strict_types=1);

namespace App\Domain\Shopping\Contracts;

use App\Models\ShoppingList;
use Illuminate\Support\Collection;

interface ShoppingListRepositoryInterface
{
    public function create(array $data): ShoppingList;
    public function findById(int $id): ?ShoppingList;
    public function getByFamily(int $familyId, bool $activeOnly = true): Collection;
    public function getByUser(int $userId, bool $activeOnly = true): Collection;
    public function update(ShoppingList $list, array $data): ShoppingList;
    public function delete(ShoppingList $list): bool;
}
