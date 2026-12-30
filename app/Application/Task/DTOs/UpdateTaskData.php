<?php

declare(strict_types=1);

namespace App\Application\Task\DTOs;

use App\Domain\Task\Enums\TaskPriority;
use App\Domain\Task\Enums\TaskStatus;
use App\Domain\Task\Enums\TaskVisibility;
use DateTimeInterface;
use InvalidArgumentException;

final readonly class UpdateTaskData
{
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public bool $hasDescription = false,
        public ?TaskVisibility $visibility = null,
        public ?TaskPriority $priority = null,
        public ?TaskStatus $status = null,
        public ?int $familyId = null,
        public bool $hasFamilyId = false,
        public ?int $assignedToId = null,
        public bool $hasAssignedToId = false,
        public ?int $categoryId = null,
        public bool $hasCategoryId = false,
        public ?DateTimeInterface $dueDate = null,
        public bool $hasDueDate = false,
    ) {
        if ($this->visibility === TaskVisibility::PRIVATE && $this->hasFamilyId && $this->familyId !== null) {
            throw new InvalidArgumentException('Личная задача не может быть привязана к семье.');
        }

        if ($this->visibility === TaskVisibility::FAMILY && $this->hasFamilyId && $this->familyId === null) {
            throw new InvalidArgumentException('Семейная задача должна быть привязана к конкретной семье.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toEloquentArray(): array
    {
        $data = [];

        if ($this->title !== null) {
            $data['title'] = $this->title;
        }

        if ($this->hasDescription) {
            $data['description'] = $this->description;
        }

        if ($this->visibility !== null) {
            $data['visibility'] = $this->visibility->value;
        }

        if ($this->priority !== null) {
            $data['priority'] = $this->priority->value;
        }

        if ($this->status !== null) {
            $data['status'] = $this->status->value;
        }

        if ($this->hasFamilyId) {
            $data['family_id'] = $this->familyId;
        }

        if ($this->hasAssignedToId) {
            $data['assigned_to'] = $this->assignedToId;
        }

        if ($this->hasCategoryId) {
            $data['task_category_id'] = $this->categoryId;
        }

        if ($this->hasDueDate) {
            $data['due_date'] = $this->dueDate?->format('Y-m-d H:i:s');
        }

        return $data;
    }
}
