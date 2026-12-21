<?php

declare(strict_types=1);

namespace App\Domain\TaskCategory\Contracts;

use App\Models\TaskCategory;
use Illuminate\Support\Collection;

interface TaskCategoryRepositoryInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): TaskCategory;

    public function findById(int $id): ?TaskCategory;

    /**
     * @return Collection<int, TaskCategory>
     */
    public function getForUser(?int $userId, ?int $familyId = null): Collection;

    /**
     * @param array<string, mixed> $data
     */
    public function update(TaskCategory $category, array $data): TaskCategory;

    public function delete(TaskCategory $category): bool;
}
