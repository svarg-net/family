<?php

declare(strict_types=1);

namespace App\Presentation\Http\Requests;

use App\Domain\Task\Enums\TaskPriority;
use App\Domain\Task\Enums\TaskStatus;
use App\Domain\Task\Enums\TaskVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:1', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'visibility' => ['sometimes', 'string', Rule::enum(TaskVisibility::class)],
            'priority' => ['sometimes', 'string', Rule::enum(TaskPriority::class)],
            'status' => ['sometimes', 'string', Rule::enum(TaskStatus::class)],
            'family_id' => ['sometimes', 'nullable', 'integer', 'exists:families,id'],
            'assigned_to' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'task_category_id' => ['sometimes', 'nullable', 'integer', 'exists:task_categories,id'],
            'due_date' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
