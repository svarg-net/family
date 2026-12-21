<?php

declare(strict_types=1);

namespace App\Domain\Task\Contracts;

use App\Application\Task\DTOs\TaskSearchCriteria;
use App\Models\Task;
use Illuminate\Pagination\LengthAwarePaginator;

interface TaskSearchInterface
{
    /**
     * @return LengthAwarePaginator<int, Task>
     */
    public function search(TaskSearchCriteria $criteria): LengthAwarePaginator;
}
