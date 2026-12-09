<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Shopping\Actions\AddShoppingItemAction;
use App\Application\Shopping\Actions\CheckListCompletionAction;
use App\Application\Shopping\Actions\CreateShoppingListAction;
use App\Application\Shopping\Actions\DeleteShoppingListAction;
use App\Application\Shopping\Actions\ToggleItemCheckedAction;
use App\Application\Shopping\Actions\UpdateShoppingItemAction;
use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Models\ShoppingListEvent;
use App\Presentation\Http\Requests\AddShoppingItemRequest;
use App\Presentation\Http\Requests\CreateShoppingListRequest;
use App\Presentation\Http\Requests\UpdateShoppingItemRequest;
use App\Presentation\Http\Resources\ShoppingItemResource;
use App\Presentation\Http\Resources\ShoppingListEventResource;
use App\Presentation\Http\Resources\ShoppingListResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use InvalidArgumentException;

final readonly class ShoppingListController
{
    public function __construct(
        private CreateShoppingListAction $createListAction,
        private AddShoppingItemAction $addItemAction,
        private UpdateShoppingItemAction $updateItemAction,
        private ToggleItemCheckedAction $toggleItemAction,
        private DeleteShoppingListAction $deleteListAction,
        private ShoppingListRepositoryInterface $listRepository,
        private ShoppingItemRepositoryInterface $itemRepository,
    ) {}

    /**
     * POST /api/shopping-lists
     */
    public function store(CreateShoppingListRequest $request): JsonResponse
    {
        $list = $this->createListAction->execute([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'visibility' => $request->validated('visibility', 'private'),
            'status' => 'active',
            'user_id' => $request->user()->id,
            'family_id' => $request->validated('family_id'),
        ]);

        return response()->json(new ShoppingListResource($list), 201);
    }

    /**
     * GET /api/shopping-lists
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $userId = $request->user()->id;

        $personalLists = $this->listRepository->getByUser($userId);

        $familyLists = collect();
        $families = $request->user()->families ?? collect();

        foreach ($families as $family) {
            $familyLists = $familyLists->merge(
                $this->listRepository->getByFamily($family->id)
            );
        }

        $allLists = $personalLists->merge($familyLists)->unique('id')->values();

        return ShoppingListResource::collection($allLists);
    }

    /**
     * GET /api/shopping-lists/{id}
     */
    public function show(int $id, Request $request): JsonResponse
    {
        $list = $this->listRepository->findById($id);

        if (!$list) {
            return response()->json(['message' => 'Список покупок не найден'], 404);
        }

        if (!$list->canEdit($request->user())) {
            return response()->json(['message' => 'Доступ запрещён'], 403);
        }

        $list->load(['items', 'user', 'family']);

        return response()->json(new ShoppingListResource($list), 200);
    }

    /**
     * POST /api/shopping-lists/{id}/items
     */
    public function addItem(int $id, AddShoppingItemRequest $request): JsonResponse
    {
        try {
            $item = $this->addItemAction->execute($id, $request->validated(), $request->user());

            return response()->json(new ShoppingItemResource($item), 201);

        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);

        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);

        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * PATCH /api/shopping-lists/{listId}/items/{itemId}/toggle
     */
    public function toggleItem(int $listId, int $itemId, Request $request): JsonResponse
    {
        try {
            $item = $this->toggleItemAction->execute($itemId, $request->user());

            return response()->json(new ShoppingItemResource($item), 200);

        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);

        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    /**
     * DELETE /api/shopping-lists/{listId}/items/{itemId}
     */
    public function deleteItem(int $listId, int $itemId, Request $request): JsonResponse
    {
        $item = $this->itemRepository->findById($itemId);

        if (!$item) {
            return response()->json(['message' => 'Товар не найден'], 404);
        }

        if (!$item->shoppingList->canEdit($request->user())) {
            return response()->json(['message' => 'Доступ запрещён'], 403);
        }

        $this->itemRepository->delete($item);

        return response()->json(['message' => 'Товар удалён'], 200);
    }

    /**
     * PUT /api/shopping-lists/{listId}/items/{itemId}
     */
    public function updateItem(int $listId, int $itemId, UpdateShoppingItemRequest $request): JsonResponse
    {
        try {
            $item = $this->updateItemAction->execute($itemId, $request->validated(), $request->user());

            return response()->json(new ShoppingItemResource($item), 200);

        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);

        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);

        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * DELETE /api/shopping-lists/{id}
     */
    public function destroy(int $id, Request $request): JsonResponse
    {
        try {
            $this->deleteListAction->execute($id, $request->user());

            return response()->json(['message' => 'Список удалён'], 200);

        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);

        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    /**
     * GET /api/shopping-lists/{id}/history
     */
    public function history(int $id, Request $request): AnonymousResourceCollection
    {
        $list = $this->listRepository->findById($id);

        if (!$list) {
            abort(404, 'Список покупок не найден');
        }

        if (!$list->canEdit($request->user())) {
            abort(403, 'Доступ запрещён');
        }

        $events = ShoppingListEvent::query()
            ->where('shopping_list_id', $id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return ShoppingListEventResource::collection($events);
    }
}
