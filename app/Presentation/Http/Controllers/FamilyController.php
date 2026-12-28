<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Family\Actions\CreateFamilyAction;
use App\Application\Family\Actions\JoinFamilyAction;
use App\Application\Family\Actions\RemoveFamilyMemberAction;
use App\Application\Family\Actions\UpdateFamilyAction;
use App\Application\Family\DTOs\CreateFamilyData;
use App\Application\Family\DTOs\JoinFamilyData;
use App\Application\Family\DTOs\UpdateFamilyData;
use App\Models\Family;
use App\Models\User;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
use App\Presentation\Http\Requests\CreateFamilyRequest;
use App\Presentation\Http\Requests\JoinFamilyRequest;
use App\Presentation\Http\Requests\UpdateFamilyRequest;
use App\Presentation\Http\Resources\FamilyResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final readonly class FamilyController
{
    use HasAuthenticatedUser;

    public function __construct(
        private CreateFamilyAction       $createFamilyAction,
        private UpdateFamilyAction       $updateFamilyAction,
        private JoinFamilyAction         $joinFamilyAction,
        private RemoveFamilyMemberAction $removeFamilyMemberAction
    ) {
    }

    /**
     * Список семей текущего пользователя
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->getAuthenticatedUser($request);

        $families = $user->families()
            ->with('owner')
            ->withCount('members')
            ->get();

        return FamilyResource::collection($families);
    }


    public function store(CreateFamilyRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        $dto = new CreateFamilyData(
            name: $request->validated('name'),
            description: $request->validated('description'),
            avatar: $request->validated('avatar'),
            owner: $user,
        );

        $family = $this->createFamilyAction->execute($dto);

        return (new FamilyResource($family))
            ->response()
            ->setStatusCode(201);
    }

    public function update(int $id, UpdateFamilyRequest $request): FamilyResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $dto = new UpdateFamilyData(
                familyId: $id,
                name: $request->validated('name'),
                description: $request->validated('description'),
                avatar: $request->validated('avatar'),
            );

            $family = $this->updateFamilyAction->execute($dto, $user->id);

            return new FamilyResource($family);
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        } catch (ModelNotFoundException) {
            return response()->json([
                'message' => 'Семья не найдена',
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function join(JoinFamilyRequest $request): FamilyResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $dto = new JoinFamilyData(
                inviteCode: strtoupper((string) $request->validated('invite_code')),
                user: $user,
            );

            $family = $this->joinFamilyAction->execute($dto);

            return new FamilyResource($family);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function removeMember(Family $family, User $user, Request $request): JsonResponse
    {
        $currentUser = $this->getAuthenticatedUser($request);

        $this->removeFamilyMemberAction->execute(
            family: $family,
            targetUser: $user,
            currentUserId: $currentUser->id
        );

        return response()->json([
            'message' => 'Участник успешно удален из семьи',
        ], 200);
    }
}
