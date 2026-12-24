<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Shopping\Actions\AddShoppingItemAction;
use App\Application\Shopping\Actions\CreateShoppingListAction;
use App\Application\Shopping\Actions\DeleteShoppingListAction;
use App\Application\Shopping\Actions\ToggleItemCheckedAction;
use App\Application\Shopping\Actions\UpdateShoppingItemAction;
use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Models\ShoppingListEvent;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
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
use InvalidArgumentException;

final readonly class ShoppingListController
{
    use HasAuthenticatedUser;

    public function __construct(
        private CreateShoppingListAction        $createListAction,
        private AddShoppingItemAction           $addItemAction,
        private UpdateShoppingItemAction        $updateItemAction,
        private ToggleItemCheckedAction         $toggleItemAction,
        private DeleteShoppingListAction        $deleteListAction,
        private ShoppingListRepositoryInterface $listRepository,
        private ShoppingItemRepositoryInterface $itemRepository,
    ) {
    }

    /**
     * POST /api/shopping-lists
     */
    public function store(CreateShoppingListRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        $list = $this->createListAction->execute([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'visibility' => $request->validated('visibility', 'private'),
            'status' => 'active',
            'user_id' => $user->id,
            'family_id' => $request->validated('family_id'),
        ]);

        return (new ShoppingListResource($list))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/shopping-lists
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->getAuthenticatedUser($request);

        $personalLists = $this->listRepository->getByUser($user->id);

        $familyLists = collect();
        $families = $user->families ?? collect();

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
    public function show(int $id, Request $request): ShoppingListResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        $list = $this->listRepository->findById($id);

        if (!$list) {
            return response()->json(['message' => 'Список покупок не найден'], 404);
        }

        if (!$list->canEdit($user)) {
            return response()->json(['message' => 'Доступ запрещён'], 403);
        }

        $list->load(['items', 'user', 'family']);

        return new ShoppingListResource($list);
    }

    /**
     * POST /api/shopping-lists/{id}/items
     */
    public function addItem(int $id, AddShoppingItemRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $item = $this->addItemAction->execute($id, $request->validated(), $user);

            return (new ShoppingItemResource($item))
                ->response()
                ->setStatusCode(201);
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
    public function toggleItem(int $listId, int $itemId, Request $request): ShoppingItemResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $item = $this->toggleItemAction->execute($itemId, $user);

            return new ShoppingItemResource($item);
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
        $user = $this->getAuthenticatedUser($request);
        $item = $this->itemRepository->findById($itemId);

        if (!$item) {
            return response()->json(['message' => 'Товар не найден'], 404);
        }

        if (!$item->shoppingList->canEdit($user)) {
            return response()->json(['message' => 'Доступ запрещён'], 403);
        }

        $this->itemRepository->delete($item);

        return response()->json(['message' => 'Товар удалён'], 200);
    }

    /**
     * PUT /api/shopping-lists/{listId}/items/{itemId}
     */
    public function updateItem(int $listId, int $itemId, UpdateShoppingItemRequest $request): ShoppingItemResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $item = $this->updateItemAction->execute($itemId, $request->validated(), $user);

            return new ShoppingItemResource($item);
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
        $user = $this->getAuthenticatedUser($request);

        try {
            $this->deleteListAction->execute($id, $user);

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
        $user = $this->getAuthenticatedUser($request);
        $list = $this->listRepository->findById($id);

        if (!$list) {
            abort(404, 'Список покупок не найден');
        }

        if (!$list->canEdit($user)) {
            abort(403, 'Доступ запрещён');
        }

        $events = ShoppingListEvent::where('shopping_list_id', $list->id)
            ->with('user')
            ->latest()
            ->get();

        return ShoppingListEventResource::collection($events);
    }
}
