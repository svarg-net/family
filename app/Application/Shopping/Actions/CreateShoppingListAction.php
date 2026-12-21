<?php

declare(strict_types=1);

namespace App\Application\Shopping\Actions;

use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Models\ShoppingList;

final readonly class CreateShoppingListAction
{
    public function __construct(
        private ShoppingListRepositoryInterface $repository
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function execute(array $data): ShoppingList
    {
        return $this->repository->create($data);
    }
}
