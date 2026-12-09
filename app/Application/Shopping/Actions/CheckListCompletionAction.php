<?php

declare(strict_types=1);

namespace App\Application\Shopping\Actions;

use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Domain\Shopping\Enums\ShoppingListEventType;
use App\Domain\Shopping\Services\ShoppingListEventLogger;
use App\Models\ShoppingList;
use App\Models\User;

final readonly class CheckListCompletionAction
{
    public function __construct(
        private ShoppingListRepositoryInterface $listRepository,
        private ShoppingListEventLogger $eventLogger
    ) {}

    public function execute(ShoppingList $list, User $user): ShoppingList
    {
        if ($list->status !== 'active') {
            return $list;
        }

        $totalItems = $list->items()->count();
        $boughtItems = $list->items()->where('is_bought', true)->count();

        if ($totalItems > 0 && $totalItems === $boughtItems) {
            $this->listRepository->update($list, ['status' => 'completed']);

            $this->eventLogger->log(
                $list->id,
                $user,
                ShoppingListEventType::LIST_COMPLETED,
                "{$user->name} завершил(а) список '{$list->name}'",
                ['total_items' => $totalItems]
            );
        }

        return $list;
    }
}
