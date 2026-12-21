<?php

declare(strict_types=1);

namespace App\Application\ExpenseCategory\Actions;

use App\Domain\ExpenseCategory\Contracts\ExpenseCategoryRepositoryInterface;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final readonly class CreateExpenseCategoryAction
{
    public function __construct(
        private ExpenseCategoryRepositoryInterface $repository
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws AuthorizationException
     */
    public function execute(array $data, User $user): ExpenseCategory
    {
        if (isset($data['family_id'])) {
            $family = $user->families()->where('families.id', $data['family_id'])->first();
            if (!$family) {
                throw new AuthorizationException('Вы не являетесь членом этой семьи.');
            }
            $data['user_id'] = null;
        } else {
            $data['user_id'] = $user->id;
            $data['family_id'] = null;
        }

        return $this->repository->create($data);
    }
}
