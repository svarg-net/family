<?php

namespace Tests\Feature;

use App\Application\Task\DTOs\TaskSearchCriteria;
use App\Domain\Task\Enums\TaskStatus;
use App\Infrastructure\Elasticsearch\Repositories\ElasticTaskSearchRepository;
use App\Models\Family;
use App\Models\Task;
use App\Models\User;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientInterface;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\TestCase;

/**
 * Расширяем ClientInterface для PHPUnit 11+, чтобы физически объявить магический метод search()
 */
interface MockableElasticClient extends ClientInterface
{
    /**
     * @param array<string, mixed> $params
     */
    public function search(array $params = []): mixed;
}
class ElasticTaskSearchRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_paginated_tasks_based_on_es_ids(): void
    {
        $user = User::factory()->create();

        $task1 = Task::create([
            'user_id' => $user->id,
            'title' => 'Важная задача',
            'status' => 'todo',
            'visibility' => 'private'
        ]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Другая задача',
            'status' => 'done',
            'visibility' => 'private'
        ]);

        $mockClient = $this->createMockClient();

        $mockClient->expects($this->once())
            ->method('search')
            ->with($this->callback(function ($params) use ($user) {
                return $params['index'] === 'tasks' &&
                    isset($params['body']['query']['bool']['filter'][0]['term']['user_id']) &&
                    $params['body']['query']['bool']['filter'][0]['term']['user_id'] === $user->id;
            }))
            ->willReturn([
                'hits' => [
                    'total' => ['value' => 1],
                    'hits' => [
                        ['_id' => (string) $task1->id],
                    ],
                ],
            ]);

        $repository = new ElasticTaskSearchRepository($mockClient);

        $criteria = new TaskSearchCriteria(
            keyword: '',
            status: null,
            userId: $user->id,
            familyId: null,
            limit: 15,
            offset: 0
        );

        $result = $repository->search($criteria);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(1, $result);
        $this->assertEquals($task1->id, $result->first()?->id);
    }

    public function test_search_handles_missing_index_gracefully(): void
    {
        $user = User::factory()->create();

        $exception = new ClientResponseException('Not Found', 404);

        $mockClient = $this->createMockClient();
        $mockClient->expects($this->once())
            ->method('search')
            ->willThrowException($exception);

        $repository = new ElasticTaskSearchRepository($mockClient);

        $criteria = new TaskSearchCriteria(
            keyword: '',
            status: null,
            userId: $user->id,
            familyId: null,
            limit: 15,
            offset: 0
        );

        $result = $repository->search($criteria);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(0, $result);
        $this->assertEquals(0, $result->total());
    }

    public function test_search_filters_by_keyword_with_fuzziness(): void
    {
        $user = User::factory()->create();

        $task1 = Task::create([
            'user_id' => $user->id,
            'title' => 'Купить молоко',
            'description' => 'Свежее молоко из магазина',
            'status' => 'todo',
            'visibility' => 'private'
        ]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Отчёт за месяц',
            'description' => 'Подготовить отчёт для руководства',
            'status' => 'todo',
            'visibility' => 'private'
        ]);

        $mockClient = $this->createMockClient();

        $mockClient->expects($this->once())
            ->method('search')
            ->with($this->callback(function ($params) use ($user) {
                $query = $params['body']['query'];

                $hasMultiMatch = isset($query['bool']['must'][0]['multi_match']);

                if (!$hasMultiMatch) {
                    return false;
                }

                $multiMatch = $query['bool']['must'][0]['multi_match'];

                return $multiMatch['query'] === 'молоко' &&
                    $multiMatch['fields'] === ['title^2', 'description'] &&
                    $multiMatch['fuzziness'] === 'AUTO' &&
                    isset($query['bool']['filter'][0]['term']['user_id']) &&
                    $query['bool']['filter'][0]['term']['user_id'] === $user->id;
            }))
            ->willReturn([
                'hits' => [
                    'total' => ['value' => 1],
                    'hits' => [
                        ['_id' => (string) $task1->id],
                    ],
                ],
            ]);

        $repository = new ElasticTaskSearchRepository($mockClient);

        $criteria = new TaskSearchCriteria(
            keyword: 'молоко',
            status: null,
            userId: $user->id,
            familyId: null,
            limit: 15,
            offset: 0
        );

        $result = $repository->search($criteria);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(1, $result);
        $this->assertEquals($task1->id, $result->first()?->id);
        $this->assertEquals(1, $result->total());
    }

    public function test_search_filters_by_status(): void
    {
        $user = User::factory()->create();

        $task1 = Task::create([
            'user_id' => $user->id,
            'title' => 'Активная задача',
            'status' => 'in_progress',
            'visibility' => 'private'
        ]);

        $mockClient = $this->createMockClient();

        $mockClient->expects($this->once())
            ->method('search')
            ->with($this->callback(function ($params) {
                $query = $params['body']['query'];

                $statusFilter = null;
                foreach ($query['bool']['filter'] as $filter) {
                    if (isset($filter['term']['status'])) {
                        $statusFilter = $filter['term']['status'];
                        break;
                    }
                }

                return $statusFilter === 'in_progress';
            }))
            ->willReturn([
                'hits' => [
                    'total' => ['value' => 1],
                    'hits' => [
                        ['_id' => (string) $task1->id],
                    ],
                ],
            ]);

        $repository = new ElasticTaskSearchRepository($mockClient);

        $criteria = new TaskSearchCriteria(
            keyword: '',
            status: TaskStatus::IN_PROGRESS,
            userId: $user->id,
            familyId: null,
            limit: 15,
            offset: 0
        );

        $result = $repository->search($criteria);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(1, $result);
    }

    public function test_search_filters_by_family_id(): void
    {
        $user = User::factory()->create();
        $family = Family::create([
            'name' => 'Тестовая семья',
            'owner_id' => $user->id,
            'invite_code' => 'TEST123',
        ]);
        $familyId = $family->id;
        $task1 = Task::create([
            'user_id' => $user->id,
            'title' => 'Семейная задача',
            'status' => 'todo',
            'visibility' => 'family',
            'family_id' => $familyId,
        ]);

        $mockClient = $this->createMockClient();

        $mockClient->expects($this->once())
            ->method('search')
            ->with($this->callback(function ($params) use ($familyId) {
                $query = $params['body']['query'];

                $familyFilter = null;
                foreach ($query['bool']['filter'] as $filter) {
                    if (isset($filter['term']['family_id'])) {
                        $familyFilter = $filter['term']['family_id'];
                        break;
                    }
                }

                return $familyFilter === $familyId;
            }))
            ->willReturn([
                'hits' => [
                    'total' => ['value' => 1],
                    'hits' => [
                        ['_id' => (string) $task1->id],
                    ],
                ],
            ]);

        $repository = new ElasticTaskSearchRepository($mockClient);

        $criteria = new TaskSearchCriteria(
            keyword: '',
            status: null,
            userId: $user->id,
            familyId: $familyId,
            limit: 15,
            offset: 0
        );

        $result = $repository->search($criteria);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(1, $result);
    }

    public function test_search_uses_match_all_when_no_criteria(): void
    {
        $mockClient = $this->createMockClient();

        $mockClient->expects($this->once())
            ->method('search')
            ->with($this->callback(function ($params) {
                $query = $params['body']['query'];

                return isset($query['match_all']) && is_object($query['match_all']);
            }))
            ->willReturn([
                'hits' => [
                    'total' => ['value' => 0],
                    'hits' => [],
                ],
            ]);

        $repository = new ElasticTaskSearchRepository($mockClient);

        $criteria = new TaskSearchCriteria(
            keyword: '',
            status: null,
            userId: null,
            familyId: null,
            limit: 15,
            offset: 0
        );

        $result = $repository->search($criteria);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(0, $result);
    }

    public function test_search_rethrows_non_404_exceptions(): void
    {
        $user = User::factory()->create();

        $exception = new ClientResponseException('Internal Server Error', 500);

        $mockClient = $this->createMockClient();
        $mockClient->expects($this->once())
            ->method('search')
            ->willThrowException($exception);

        $repository = new ElasticTaskSearchRepository($mockClient);

        $criteria = new TaskSearchCriteria(
            keyword: '',
            status: null,
            userId: $user->id,
            familyId: null,
            limit: 15,
            offset: 0
        );

        $this->expectException(ClientResponseException::class);
        $this->expectExceptionCode(500);

        $repository->search($criteria);
    }

    /**
     * @return MockableElasticClient&MockObject
     */
    private function createMockClient(): MockableElasticClient
    {
        return $this->createMock(MockableElasticClient::class);
    }

}
