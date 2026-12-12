<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\ExpenseCategory\Actions\CreateExpenseCategoryAction;
use App\Application\ExpenseCategory\Actions\DeleteExpenseCategoryAction;
use App\Application\ExpenseCategory\Actions\UpdateExpenseCategoryAction;
use App\Domain\ExpenseCategory\Contracts\ExpenseCategoryRepositoryInterface;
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
    public function __construct(
        private CreateExpenseCategoryAction        $createAction,
        private UpdateExpenseCategoryAction        $updateAction,
        private DeleteExpenseCategoryAction        $deleteAction,
        private ExpenseCategoryRepositoryInterface $repository,
    )
    {
    }

    public function store(ExpenseCategoryRequest $request): JsonResponse
    {
        try {
            $category = $this->createAction->execute($request->validated(), $request->user());
            return response()->json(new ExpenseCategoryResource($category), 201);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $userId = $request->user()->id;
        $familyId = $request->query('family_id');
        $includeSystem = $request->query('include_system', true) === 'true';

        $categories = $this->repository->getForUser($userId, $familyId, $includeSystem);

        return ExpenseCategoryResource::collection($categories);
    }

    public function show(int $id): JsonResponse
    {
        $category = $this->repository->findById($id);

        if (!$category) {
            return response()->json(['message' => 'Категория не найдена'], 404);
        }

        return response()->json(new ExpenseCategoryResource($category), 200);
    }

    public function update(int $id, ExpenseCategoryRequest $request): JsonResponse
    {
        try {
            $category = $this->updateAction->execute($id, $request->validated(), $request->user());
            return response()->json(new ExpenseCategoryResource($category), 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        try {
            $this->deleteAction->execute($id, $request->user());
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
