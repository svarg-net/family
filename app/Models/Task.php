<?php

namespace App\Models;

use App\Domain\Task\Enums\TaskPriority;
use App\Domain\Task\Enums\TaskStatus;
use App\Domain\Task\Enums\TaskVisibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property TaskStatus $status
 * @property TaskPriority $priority
 * @property TaskVisibility $visibility
 * @property int|null $task_category_id
 * @property int $user_id
 * @property int|null $family_id
 * @property int|null $assigned_to
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 *
 * @property-read TaskCategory|null $taskCategory
 * @property-read User $user
 * @property-read Family|null $family
 * @property-read User|null $assignedTo
 */
#[Fillable([
    'title', 'description', 'visibility', 'status', 'priority',
    'due_date', 'task_category_id', 'user_id', 'family_id', 'assigned_to'
])]
class Task extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'task_category_id' => 'integer',
            'user_id' => 'integer',
            'family_id' => 'integer',
            'assigned_to' => 'integer',
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'visibility' => TaskVisibility::class,
        ];
    }

    /**
     * @return BelongsTo<TaskCategory, $this>
     */
    public function taskCategory(): BelongsTo
    {
        return $this->belongsTo(TaskCategory::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Family, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
