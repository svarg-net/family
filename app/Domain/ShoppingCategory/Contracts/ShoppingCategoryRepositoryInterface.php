<?php

declare(strict_types=1);

namespace App\Domain\ShoppingCategory\Contracts;

use App\Models\ShoppingCategory;
use Illuminate\Support\Collection;

interface ShoppingCategoryRepositoryInterface
{
    public function create(array $data): ShoppingCategory;
    public function findById(int $id): ?ShoppingCategory;
    public function getForUser(?int $userId, ?int $familyId = null): Collection;
    public function update(ShoppingCategory $category, array $data): ShoppingCategory;
    public function delete(ShoppingCategory $category): bool;
}
