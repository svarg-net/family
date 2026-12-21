<?php

declare(strict_types=1);

namespace App\Application\ExpenseCategory\Actions;

use App\Domain\ExpenseCategory\Contracts\ExpenseCategoryRepositoryInterface;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateExpenseCategoryAction
{
    public function __construct(
        private ExpenseCategoryRepositoryInterface $repository
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     */
    public function execute(int $id, array $data, User $user): ExpenseCategory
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
