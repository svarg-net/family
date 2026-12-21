<?php

declare(strict_types=1);

namespace App\Application\IncomeCategory\Actions;

use App\Domain\IncomeCategory\Contracts\IncomeCategoryRepositoryInterface;
use App\Models\IncomeCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateIncomeCategoryAction
{
    public function __construct(
        private IncomeCategoryRepositoryInterface $repository
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     */
    public function execute(int $id, array $data, User $user): IncomeCategory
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
