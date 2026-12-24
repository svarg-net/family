<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\IncomeCategory\Actions\CreateIncomeCategoryAction;
use App\Application\IncomeCategory\Actions\DeleteIncomeCategoryAction;
use App\Application\IncomeCategory\Actions\UpdateIncomeCategoryAction;
use App\Domain\IncomeCategory\Contracts\IncomeCategoryRepositoryInterface;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
use App\Presentation\Http\Requests\IncomeCategoryRequest;
use App\Presentation\Http\Resources\IncomeCategoryResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

final readonly class IncomeCategoryController
{
    use HasAuthenticatedUser;

    public function __construct(
        private CreateIncomeCategoryAction        $createAction,
        private UpdateIncomeCategoryAction        $updateAction,
        private DeleteIncomeCategoryAction        $deleteAction,
        private IncomeCategoryRepositoryInterface $repository,
    ) {
    }

    public function store(IncomeCategoryRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $category = $this->createAction->execute($request->validated(), $user);

            return (new IncomeCategoryResource($category))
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

        return IncomeCategoryResource::collection($categories);
    }

    public function show(int $id): IncomeCategoryResource|JsonResponse
    {
        $category = $this->repository->findById($id);

        if (!$category) {
            return response()->json(['message' => 'Категория не найдена'], 404);
        }

        return new IncomeCategoryResource($category);
    }

    public function update(int $id, IncomeCategoryRequest $request): IncomeCategoryResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $category = $this->updateAction->execute($id, $request->validated(), $user);

            return new IncomeCategoryResource($category);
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
