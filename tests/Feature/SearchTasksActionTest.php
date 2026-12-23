<?php

namespace Tests\Feature;

use App\Application\Task\Actions\SearchTasksAction;
use App\Application\Task\DTOs\TaskSearchCriteria;
use App\Domain\Task\Contracts\TaskSearchInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class SearchTasksActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_execute_delegates_to_search_repository(): void
    {
        $criteria = new TaskSearchCriteria(
            keyword: 'тест',
            status: null,
            userId: 1,
            familyId: null,
            limit: 10,
            offset: 0
        );

        $expectedPaginator = new LengthAwarePaginator([], 0, 10, 1);

        // Мокаем интерфейс TaskSearchInterface
        $mockRepository = Mockery::mock(TaskSearchInterface::class);
        $mockRepository->shouldReceive('search')
            ->once()
            ->with($criteria)
            ->andReturn($expectedPaginator);
        /** @var TaskSearchInterface&Mockery\MockInterface $mockRepository */
        $action = new SearchTasksAction($mockRepository);

        $result = $action->execute($criteria);

        $this->assertSame($expectedPaginator, $result);
        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }
}
