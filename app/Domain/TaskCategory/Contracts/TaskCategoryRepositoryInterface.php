<?php

declare(strict_types=1);

namespace App\Domain\TaskCategory\Contracts;

use App\Models\TaskCategory;
use Illuminate\Support\Collection;

interface TaskCategoryRepositoryInterface
{
    public function create(array $data): TaskCategory;
    public function findById(int $id): ?TaskCategory;
    public function getForUser(?int $userId, ?int $familyId = null): Collection;
    public function update(TaskCategory $category, array $data): TaskCategory;
    public function delete(TaskCategory $category): bool;
}
