<?php

declare(strict_types=1);

namespace App\Application\ExpenseCategory\Actions;

use App\Domain\ExpenseCategory\Contracts\ExpenseCategoryRepositoryInterface;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

final readonly class DeleteExpenseCategoryAction
{
    public function __construct(
        private ExpenseCategoryRepositoryInterface $repository
    )
    {
    }

    /**
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     */
    public function execute(int $id, User $user): bool
    {
        $category = $this->repository->findById($id);

        if (!$category) {
            throw new ModelNotFoundException('Категория не найдена.');
        }

        if (!$category->canEdit($user)) {
            throw new AuthorizationException('У вас нет прав для удаления этой категории.');
        }

        if ($category->isInUse()) {
            throw new InvalidArgumentException('Нельзя удалить категорию, которая используется в транзакциях.');
        }

        return $this->repository->delete($category);
    }
}
