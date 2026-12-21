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
use InvalidArgumentException;

final readonly class AddShoppingItemAction
{
    public function __construct(
        private ShoppingItemRepositoryInterface $itemRepository,
        private ShoppingListRepositoryInterface $listRepository,
        private ShoppingListEventLogger         $eventLogger
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     */
    public function execute(int $listId, array $data, User $user): ShoppingItem
    {
        $list = $this->listRepository->findById($listId);

        if (!$list) {
            throw new ModelNotFoundException('Список покупок не найден.');
        }

        if (!$list->canEdit($user)) {
            throw new AuthorizationException('У вас нет прав для редактирования этого списка.');
        }

        if ($list->status !== 'active') {
            throw new InvalidArgumentException('Нельзя добавлять товары в неактивный список.');
        }

        $data['shopping_list_id'] = $listId;
        $data['added_by'] = $user->id;

        $item = $this->itemRepository->create($data);

        $this->eventLogger->log(
            $listId,
            $user,
            ShoppingListEventType::ITEM_ADDED,
            "{$user->name} добавил(а) товар '{$item->name}'",
            ['item_id' => $item->id, 'item_name' => $item->name, 'quantity' => $item->quantity, 'unit' => $item->unit]
        );

        return $item;
    }
}
