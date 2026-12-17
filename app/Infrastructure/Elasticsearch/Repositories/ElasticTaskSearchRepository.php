<?php

declare(strict_types=1);

namespace App\Infrastructure\Elasticsearch\Repositories;

use App\Application\Task\DTOs\TaskSearchCriteria;
use App\Domain\Task\Contracts\TaskSearchInterface;
use App\Models\Task;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class ElasticTaskSearchRepository implements TaskSearchInterface
{
    private string $index;

    public function __construct(
        private Client $client,
    ) {
        $this->index = config('services.elasticsearch.index', 'tasks');
    }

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
            $response = $this->client->search($params);
            $hits = $response['hits']['hits'] ?? [];
            $total = $response['hits']['total']['value'] ?? 0;

            $taskIds = collect($hits)->pluck('_id')->filter()->map(fn ($id) => (int) $id)->toArray();

            $tasks = Task::with(['taskCategory', 'assignedTo', 'family'])->findMany($taskIds);

            $sortedTasks = collect($taskIds)
                ->map(fn ($id) => $tasks->firstWhere('id', $id))
                ->filter();

            $currentPage = $criteria->limit > 0 ? intdiv($criteria->offset, $criteria->limit) + 1 : 1;

            return new LengthAwarePaginator(
                $sortedTasks,
                $total,
                $criteria->limit,
                $currentPage,
                ['path' => request()->url(), 'query' => request()->query()]
            );
        } catch (ClientResponseException $e) {
            if ($e->getCode() === 404) {
                return new LengthAwarePaginator([], 0, $criteria->limit, 1);
            }
            throw $e;
        }
    }
}
