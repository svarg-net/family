<?php

declare(strict_types=1);

namespace App\Application\Shopping\Actions;

use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Domain\Shopping\Enums\ShoppingListEventType;
use App\Domain\Shopping\Services\ShoppingListEventLogger;
use App\Models\ShoppingItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateShoppingItemAction
{
    public function __construct(
        private ShoppingItemRepositoryInterface $itemRepository,
        private ShoppingListEventLogger $eventLogger
    ) {}

    /**
     * @param array<string, mixed> $data
     *
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     */
    public function execute(int $itemId, array $data, User $user): ShoppingItem
    {
        $item = $this->itemRepository->findById($itemId);

        if (!$item) {
            throw new ModelNotFoundException('Товар не найден.');
        }

        if (!$item->shoppingList->canEdit($user)) {
            throw new AuthorizationException('У вас нет прав для редактирования этого списка.');
        }

        if ($item->shoppingList->status !== 'active') {
            throw new \InvalidArgumentException('Нельзя редактировать товары в неактивном списке.');
        }

        $oldValues = [
            'name' => $item->name,
            'quantity' => (float) $item->quantity,
            'unit' => $item->unit,
        ];

        $updatedItem = $this->itemRepository->update($item, $data);

        $changes = [];
        if (isset($data['name']) && $data['name'] !== $oldValues['name']) {
            $changes[] = "название: '{$oldValues['name']}' → '{$data['name']}'";
        }
        if (isset($data['quantity']) && (float) $data['quantity'] !== $oldValues['quantity']) {
            $changes[] = "количество: {$oldValues['quantity']} → {$data['quantity']}";
        }
        if (isset($data['unit']) && $data['unit'] !== $oldValues['unit']) {
            $changes[] = "единица: '{$oldValues['unit']}' → '{$data['unit']}'";
        }

        $description = !empty($changes)
            ? "{$user->name} изменил(а) товар '{$updatedItem->name}' (" . implode(', ', $changes) . ")"
            : "{$user->name} обновил(а) товар '{$updatedItem->name}'";

        $this->eventLogger->log(
            $updatedItem->shopping_list_id,
            $user,
            ShoppingListEventType::ITEM_UPDATED,
            $description,
            [
                'item_id' => $updatedItem->id,
                'old_values' => $oldValues,
                'new_values' => $data,
            ]
        );

        return $updatedItem;
    }
}
