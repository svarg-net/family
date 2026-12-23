<?php

declare(strict_types=1);

namespace App\Infrastructure\Elasticsearch\Repositories;

use App\Application\Task\DTOs\TaskSearchCriteria;
use App\Domain\Task\Contracts\TaskSearchInterface;
use App\Models\Task;
use Elastic\Elasticsearch\ClientInterface;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Elastic\Elasticsearch\Response\Elasticsearch;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class ElasticTaskSearchRepository implements TaskSearchInterface
{
    private string $index;

    public function __construct(
        private ClientInterface $client,
    ) {
        $index = config('services.elasticsearch.index', 'tasks');
        $this->index = is_string($index) ? $index : 'tasks';
    }

    /**
     * @return LengthAwarePaginator<int, Task>
     */
    public function search(TaskSearchCriteria $criteria): LengthAwarePaginator
    {
        $query = [
            'bool' => [
                'must' => [],
                'filter' => [],
            ],
        ];

        if (!empty($criteria->keyword)) {
            $query['bool']['must'][] = [
                'multi_match' => [
                    'query' => $criteria->keyword,
                    'fields' => ['title^2', 'description'],
                    'fuzziness' => 'AUTO',
                ],
            ];
        }

        if ($criteria->status !== null) {
            $query['bool']['filter'][] = ['term' => ['status' => $criteria->status->value]];
        }

        if ($criteria->userId !== null) {
            $query['bool']['filter'][] = ['term' => ['user_id' => $criteria->userId]];
        }

        if ($criteria->familyId !== null) {
            $query['bool']['filter'][] = ['term' => ['family_id' => $criteria->familyId]];
        }

        $finalQuery = ($query['bool']['must'] || $query['bool']['filter'])
            ? $query
            : ['match_all' => new \stdClass()];

        $params = [
            'index' => $this->index,
            'body' => [
                'query' => $finalQuery,
                'from' => $criteria->offset,
                'size' => $criteria->limit,
                'sort' => [['created_at' => ['order' => 'desc']]],
            ],
        ];

        try {
            /** @var \Elastic\Elasticsearch\Client $client */
            $client = $this->client;

            /** @var Elasticsearch|array<string, mixed> $rawResponse */
            $rawResponse = $client->search($params);
            $response = $rawResponse instanceof Elasticsearch ? $rawResponse->asArray() : $rawResponse;


            /** @var array<string, mixed> $hitsData */
            $hitsData = is_array($response['hits'] ?? null) ? $response['hits'] : [];

            /** @var list<array<string, mixed>> $hits */
            $hits = is_array($hitsData['hits'] ?? null) ? $hitsData['hits'] : [];

            $totalValue = is_array($hitsData['total'] ?? null) ? ($hitsData['total']['value'] ?? 0) : 0;
            $total = is_numeric($totalValue) ? (int) $totalValue : 0;

            /** @var list<int> $taskIds */
            $taskIds = collect($hits)
                ->pluck('_id')
                ->filter(static fn (mixed $id): bool => is_numeric($id))
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            $tasks = Task::with(['taskCategory', 'assignedTo', 'family'])->findMany($taskIds);

            $sortedTasks = collect($taskIds)
                ->map(static fn (int $id): ?Task => $tasks->firstWhere('id', $id))
                ->filter()
                ->values();

            $currentPage = $criteria->limit > 0 ? intdiv($criteria->offset, $criteria->limit) + 1 : 1;

            return new LengthAwarePaginator(
                $sortedTasks,
                $total,
                $criteria->limit,
                $currentPage,
                [
                    'path' => request()->url(),
                    'query' => request()->query(),
                ]
            );
        } catch (ClientResponseException $e) {
            if ($e->getCode() === 404) {
                return new LengthAwarePaginator([], 0, $criteria->limit, 1);
            }
            throw $e;
        }
    }
}
