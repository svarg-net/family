<?php

declare(strict_types=1);

namespace App\Domain\Task\Contracts;

use App\Application\Task\DTOs\TaskSearchCriteria;
use Illuminate\Pagination\LengthAwarePaginator;

interface TaskSearchInterface
{
    /**
     * @return \Illuminate\Pagination\LengthAwarePaginator<\App\Models\Task>
     */
    public function search(TaskSearchCriteria $criteria): LengthAwarePaginator;
}
