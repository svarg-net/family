<?php

declare(strict_types=1);

namespace App\Application\Task\Actions;

use App\Domain\Task\Contracts\TaskRepositoryInterface;
use Illuminate\Support\Collection;

final readonly class GetUserTasksAction
{
    public function __construct(
        private TaskRepositoryInterface $repository
    )
    {
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Task>
     */
    public function execute(int $userId, ?string $status = null): Collection
    {
        return $this->repository->getForUser($userId, $status);
    }
}
