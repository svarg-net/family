<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Contracts;

use App\Models\Transaction;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TransactionRepositoryInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Transaction;

    /**
     * Найти транзакцию по ID
     */
    public function findById(int $id): ?Transaction;

    /**
     * @return Collection<int, Transaction>
     */
    public function getByAccount(int $accountId, string $type = 'all'): Collection;

    /**
     * @return Collection<int, Transaction>
     */
    public function getRecentByUser(int $userId, int $limit = 10): Collection;

    /**
     * @return \Illuminate\Pagination\LengthAwarePaginator<\App\Models\Transaction>
     */
    public function getByUser(int $userId, ?string $type = null, int $perPage = 20): LengthAwarePaginator;

    /**
     * Удалить транзакцию (soft delete)
     */
    public function delete(Transaction $transaction): bool;

    /**
     * @param array<string, mixed> $data
     */
    public function update(Transaction $transaction, array $data): Transaction;

    public function findByIdempotencyKey(string $key): ?Transaction;
}
