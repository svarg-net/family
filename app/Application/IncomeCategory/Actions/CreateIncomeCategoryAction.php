<?php

declare(strict_types=1);

namespace App\Application\IncomeCategory\Actions;

use App\Domain\IncomeCategory\Contracts\IncomeCategoryRepositoryInterface;
use App\Models\IncomeCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final readonly class CreateIncomeCategoryAction
{
    public function __construct(
        private IncomeCategoryRepositoryInterface $repository
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws AuthorizationException
     */
    public function execute(array $data, User $user): IncomeCategory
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
