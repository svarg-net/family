<?php

declare(strict_types=1);

namespace App\Application\ShoppingCategory\Actions;

use App\Domain\ShoppingCategory\Contracts\ShoppingCategoryRepositoryInterface;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

final readonly class DeleteShoppingCategoryAction
{
    public function __construct(
        private ShoppingCategoryRepositoryInterface $repository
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
            throw new InvalidArgumentException('Нельзя удалить категорию, которая используется в списках покупок.');
        }

        return $this->repository->delete($category);
    }
}
