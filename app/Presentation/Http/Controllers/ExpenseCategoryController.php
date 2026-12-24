<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\ExpenseCategory\Actions\CreateExpenseCategoryAction;
use App\Application\ExpenseCategory\Actions\DeleteExpenseCategoryAction;
use App\Application\ExpenseCategory\Actions\UpdateExpenseCategoryAction;
use App\Domain\ExpenseCategory\Contracts\ExpenseCategoryRepositoryInterface;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
use App\Presentation\Http\Requests\ExpenseCategoryRequest;
use App\Presentation\Http\Resources\ExpenseCategoryResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

final readonly class ExpenseCategoryController
{
    use HasAuthenticatedUser;

    public function __construct(
        private CreateExpenseCategoryAction        $createAction,
        private UpdateExpenseCategoryAction        $updateAction,
        private DeleteExpenseCategoryAction        $deleteAction,
        private ExpenseCategoryRepositoryInterface $repository,
    ) {
    }

    public function store(ExpenseCategoryRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $category = $this->createAction->execute($request->validated(), $user);

            return (new ExpenseCategoryResource($category))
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
        $includeSystem = $request->boolean('include_system', true);

        $categories = $this->repository->getForUser($user->id, $familyId, $includeSystem);

        return ExpenseCategoryResource::collection($categories);
    }

    public function show(int $id): ExpenseCategoryResource|JsonResponse
    {
        $category = $this->repository->findById($id);

        if (!$category) {
            return response()->json(['message' => 'Категория не найдена'], 404);
        }

        return new ExpenseCategoryResource($category);
    }

    public function update(int $id, ExpenseCategoryRequest $request): ExpenseCategoryResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $category = $this->updateAction->execute($id, $request->validated(), $user);

            return new ExpenseCategoryResource($category);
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
