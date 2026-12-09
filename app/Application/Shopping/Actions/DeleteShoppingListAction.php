<?php

declare(strict_types=1);

namespace App\Application\Shopping\Actions;

use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Domain\Shopping\Enums\ShoppingListEventType;
use App\Domain\Shopping\Services\ShoppingListEventLogger;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class DeleteShoppingListAction
{
    public function __construct(
        private ShoppingListRepositoryInterface $listRepository,
        private ShoppingListEventLogger $eventLogger
    ) {}

    /**
     * @throws ModelNotFoundException
     * @throws AuthorizationException
     */
    public function execute(int $listId, User $user): bool
    {
        $list = $this->listRepository->findById($listId);

        if (!$list) {
            throw new ModelNotFoundException('Список покупок не найден.');
        }

        if ($list->user_id !== $user->id) {
            throw new AuthorizationException('Только создатель может удалить список.');
        }

        $this->eventLogger->log(
            $list->id,
            $user,
            ShoppingListEventType::LIST_UPDATED,
            "{$user->name} удалил(а) список '{$list->name}'",
            ['list_name' => $list->name, 'items_count' => $list->items()->count()]
        );

        return $this->listRepository->delete($list);
    }
}
