<?php

declare(strict_types=1);

namespace App\Application\Shopping\Actions;

use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Domain\Shopping\Enums\ShoppingListEventType;
use App\Domain\Shopping\Services\ShoppingListEventLogger;
use App\Models\ShoppingItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class ToggleItemCheckedAction
{
    public function __construct(
        private ShoppingItemRepositoryInterface $repository,
        private ShoppingListRepositoryInterface $listRepository,
        private CheckListCompletionAction       $checkCompletionAction,
        private ShoppingListEventLogger         $eventLogger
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


        $oldStatus = $item->is_bought;
        $updatedItem = $this->repository->toggleChecked($item, $user->id);

        $action = $oldStatus ? 'снял(а) отметку с' : 'отметил(а) как купленный';
        $this->eventLogger->log(
            $updatedItem->shopping_list_id,
            $user,
            ShoppingListEventType::ITEM_TOGGLED,
            "{$user->name} {$action} товар '{$updatedItem->name}'",
            ['item_id' => $updatedItem->id, 'item_name' => $updatedItem->name, 'old_status' => $oldStatus, 'new_status' => $updatedItem->is_bought]
        );

        $this->checkCompletionAction->execute($updatedItem->shoppingList, $user);

        return $updatedItem->fresh();
    }
}
