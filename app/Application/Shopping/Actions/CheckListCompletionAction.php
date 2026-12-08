<?php

declare(strict_types=1);

namespace App\Application\Shopping\Actions;

use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Models\ShoppingList;

final readonly class CheckListCompletionAction
{
    public function __construct(
        private ShoppingListRepositoryInterface $listRepository
    ) {}

    public function execute(ShoppingList $list): ShoppingList
    {
        if ($list->status !== 'active') {
            return $list;
        }

        $totalItems = $list->items()->count();
        $boughtItems = $list->items()->where('is_bought', true)->count();

        if ($totalItems > 0 && $totalItems === $boughtItems) {
            return $this->listRepository->update($list, ['status' => 'completed']);
        }

        return $list;
    }
}
