<?php

declare(strict_types=1);

namespace App\Application\ShoppingCategory\Actions;

use App\Domain\ShoppingCategory\Contracts\ShoppingCategoryRepositoryInterface;
use App\Models\ShoppingCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateShoppingCategoryAction
{
    public function __construct(
        private ShoppingCategoryRepositoryInterface $repository
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     */
    public function execute(int $id, array $data, User $user): ShoppingCategory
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
