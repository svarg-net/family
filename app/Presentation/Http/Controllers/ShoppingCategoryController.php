<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\ShoppingCategory\Actions\CreateShoppingCategoryAction;
use App\Application\ShoppingCategory\Actions\DeleteShoppingCategoryAction;
use App\Application\ShoppingCategory\Actions\UpdateShoppingCategoryAction;
use App\Domain\ShoppingCategory\Contracts\ShoppingCategoryRepositoryInterface;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
use App\Presentation\Http\Requests\ShoppingCategoryRequest;
use App\Presentation\Http\Resources\ShoppingCategoryResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

final readonly class ShoppingCategoryController
{
    use HasAuthenticatedUser;

    public function __construct(
        private CreateShoppingCategoryAction        $createAction,
        private UpdateShoppingCategoryAction        $updateAction,
        private DeleteShoppingCategoryAction        $deleteAction,
        private ShoppingCategoryRepositoryInterface $repository,
    ) {
    }

    public function store(ShoppingCategoryRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $category = $this->createAction->execute($request->validated(), $user);

            return (new ShoppingCategoryResource($category))
                ->response()
                ->setStatusCode(201);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->getAuthenticatedUser($request);
        $familyId = $request->query('family_id') !== null ? (int) $request->query('family_id') : null;

        $categories = $this->repository->getForUser($user->id, $familyId);

        return ShoppingCategoryResource::collection($categories);
    }

    public function show(int $id): ShoppingCategoryResource|JsonResponse
    {
        $category = $this->repository->findById($id);

        if (!$category) {
            return response()->json(['message' => 'Категория не найдена'], 404);
        }

        return new ShoppingCategoryResource($category);
    }

    public function update(int $id, ShoppingCategoryRequest $request): ShoppingCategoryResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $category = $this->updateAction->execute($id, $request->validated(), $user);

            return new ShoppingCategoryResource($category);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $this->deleteAction->execute($id, $user);
            return response()->json(['message' => 'Категория удалена'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
