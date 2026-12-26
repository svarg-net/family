<?php


declare(strict_types=1);

namespace App\Application\Task\Actions;

use App\Domain\Task\Contracts\TaskSearchInterface;
use App\Domain\Task\DTOs\TaskSearchCriteria;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class SearchTasksAction
{
    public function __construct(
        private TaskSearchInterface $searchRepository
    )
    {
    }

    /**
     * @return \Illuminate\Pagination\LengthAwarePaginator<int, \App\Models\Task>
     */
    public function execute(TaskSearchCriteria $criteria): LengthAwarePaginator
    {
        return $this->searchRepository->search($criteria);
    }
}
