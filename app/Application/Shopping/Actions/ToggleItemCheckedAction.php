<?php

declare(strict_types=1);

namespace App\Application\Shopping\Actions;

use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Models\ShoppingItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class ToggleItemCheckedAction
{
    public function __construct(
        private ShoppingItemRepositoryInterface $repository,
        private CheckListCompletionAction       $checkCompletionAction
    )
    {
    }

    /**
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     */
    public function execute(int $itemId, User $user): ShoppingItem
    {
        $item = $this->repository->findById($itemId);

        if (!$item) {
            throw new ModelNotFoundException('Товар не найден.');
        }

        if (!$item->shoppingList->canEdit($user)) {
            throw new AuthorizationException('У вас нет прав для редактирования этого списка.');
        }

        $updatedItem = $this->repository->toggleChecked($item, $user->id);

        $this->checkCompletionAction->execute($updatedItem->shoppingList);

        return $updatedItem->fresh();
    }
}
