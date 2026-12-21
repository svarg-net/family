<?php

declare(strict_types=1);

namespace App\Application\TaskCategory\Actions;

use App\Domain\TaskCategory\Contracts\TaskCategoryRepositoryInterface;
use App\Models\TaskCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateTaskCategoryAction
{
    public function __construct(
        private TaskCategoryRepositoryInterface $repository
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     */
    public function execute(int $id, array $data, User $user): TaskCategory
    {
        $category = $this->repository->findById($id);

        if (!$category) {
            throw new ModelNotFoundException('Категория не найдена.');
        }

        if (!$category->canEdit($user)) {
            throw new AuthorizationException('У вас нет прав для редактирования этой категории.');
        }

        return $this->repository->update($category, $data);
    }
}
