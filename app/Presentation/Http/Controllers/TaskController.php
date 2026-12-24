<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Task\Actions\CreateTaskAction;
use App\Application\Task\Actions\GetUserTasksAction;
use App\Application\Task\Actions\UpdateTaskStatusAction;
use App\Application\Task\DTOs\CreateTaskData;
use App\Application\Task\DTOs\UpdateTaskStatusData;
use App\Domain\Task\Contracts\TaskRepositoryInterface;
use App\Domain\Task\Enums\TaskPriority;
use App\Domain\Task\Enums\TaskStatus;
use App\Domain\Task\Enums\TaskVisibility;
use App\Models\User;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
use App\Presentation\Http\Requests\CreateTaskRequest;
use App\Presentation\Http\Requests\UpdateTaskStatusRequest;
use App\Presentation\Http\Resources\TaskResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final readonly class TaskController
{
    use HasAuthenticatedUser;

    public function __construct(
        private CreateTaskAction        $createTaskAction,
        private GetUserTasksAction      $getUserTasksAction,
        private UpdateTaskStatusAction  $updateTaskStatusAction,
        private TaskRepositoryInterface $taskRepository,
    )
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->getAuthenticatedUser($request);
        $status = $request->query('status');

        $tasks = $this->getUserTasksAction->execute(
            $user->id,
            is_string($status) ? $status : null
        );

        return TaskResource::collection($tasks);
    }

    public function store(CreateTaskRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        $dto = new CreateTaskData(
            title: $request->validated('title'),
            description: $request->validated('description'),
            visibility: TaskVisibility::from($request->validated('visibility')),
            priority: TaskPriority::from($request->validated('priority')),
            creatorId: $user->id,
            familyId: $request->validated('family_id'),
            assignedToId: $request->validated('assigned_to'),
            categoryId: $request->validated('category_id'),
        );

        $task = $this->createTaskAction->execute($dto);

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    public function updateStatus(int $id, UpdateTaskStatusRequest $request): TaskResource
    {
        $user = $this->getAuthenticatedUser($request);

        $dto = new UpdateTaskStatusData(
            taskId: $id,
            userId: $user->id,
            status: TaskStatus::from($request->validated('status')),
        );

        $task = $this->updateTaskStatusAction->execute($dto);

        return new TaskResource($task);
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        $task = $this->taskRepository->findById($id);

        if (!$task) {
            return response()->json(['message' => 'Задача не найдена'], 404);
        }

        if ($task->user_id !== $user->id) {
            return response()->json(['message' => 'Доступ запрещён'], 403);
        }

        $this->taskRepository->delete($task);

        return response()->json(['message' => 'Задача удалена'], 200);
    }
}
