<?php

declare(strict_types=1);

namespace App\Application\Task\Actions;

use App\Application\Task\DTOs\UpdateTaskData;
use App\Domain\Task\Contracts\TaskRepositoryInterface;
use App\Domain\Task\Enums\TaskVisibility;
use App\Models\Task;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

final readonly class UpdateTaskAction
{
    public function __construct(
        private TaskRepositoryInterface $repository
    ) {
    }

    /**
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     */
    public function execute(int $taskId, UpdateTaskData $data, int $userId): Task
    {
        $task = $this->repository->findById($taskId);

        if (!$task) {
            throw new ModelNotFoundException('Задача не найдена.');
        }

        $isOwner = $task->user_id === $userId;
        $isFamilyMember = $task->visibility === TaskVisibility::FAMILY
            && $task->family_id !== null
            && ($task->family?->members()->where('users.id', $userId)->exists() ?? false);

        if (!$isOwner && !$isFamilyMember) {
            throw new AuthorizationException('У вас нет прав на редактирование этой задачи.');
        }

        $targetVisibility = $data->visibility ?? $task->visibility;
        $targetFamilyId = $data->hasFamilyId ? $data->familyId : $task->family_id;

        if ($targetVisibility === TaskVisibility::PRIVATE && $targetFamilyId !== null) {
            throw new InvalidArgumentException('Личная задача не может быть привязана к семье.');
        }

        if ($targetVisibility === TaskVisibility::FAMILY && $targetFamilyId === null) {
            throw new InvalidArgumentException('Семейная задача должна быть привязана к конкретной семье.');
        }

        $attributes = $data->toEloquentArray();

        if ($attributes === []) {
            return $task;
        }

        return $this->repository->update($task, $attributes);
    }
}
