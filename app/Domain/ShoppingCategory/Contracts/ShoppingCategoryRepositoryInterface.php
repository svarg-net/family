<?php

declare(strict_types=1);

namespace App\Domain\ShoppingCategory\Contracts;

use App\Models\ShoppingCategory;
use Illuminate\Support\Collection;

interface ShoppingCategoryRepositoryInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): ShoppingCategory;

    public function findById(int $id): ?ShoppingCategory;

    /**
     * @return Collection<int, ShoppingCategory>
     */
    public function getForUser(?int $userId, ?int $familyId = null): Collection;

    /**
     * @param array<string, mixed> $data
     */
    public function update(ShoppingCategory $category, array $data): ShoppingCategory;

    public function delete(ShoppingCategory $category): bool;
}
