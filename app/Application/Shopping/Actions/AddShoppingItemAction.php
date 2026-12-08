<?php

declare(strict_types=1);

namespace App\Application\Shopping\Actions;

use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Models\ShoppingItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

final readonly class AddShoppingItemAction
{
    public function __construct(
        private ShoppingItemRepositoryInterface $itemRepository,
        private ShoppingListRepositoryInterface $listRepository
    ) {}

    /**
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

        return $this->itemRepository->create($data);
    }
}
