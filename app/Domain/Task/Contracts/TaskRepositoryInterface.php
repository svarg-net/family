<?php

declare(strict_types=1);

namespace App\Domain\Task\Contracts;

use App\Models\Task;
use Illuminate\Support\Collection;

interface TaskRepositoryInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Task;

    /**
     * @param array<string, mixed> $data
     */
    public function update(Task $task, array $data): Task;

    /**
     * Удалить задачу (использует soft deletes)
     */
    public function delete(Task $task): bool;

    /**
     * Найти задачу по ID
     */
    public function findById(int $id): ?Task;

    /**
     * @return Collection<int, Task>
     */
    public function getForUser(int $userId, ?string $status = null): Collection;

    /**
     * @return Collection<int, Task>
     */
    public function getAssignedToUser(int $userId): Collection;
}
