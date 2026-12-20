<?php

declare(strict_types=1);

namespace App\Domain\Account\Contracts;

use App\Models\Account;
use Illuminate\Support\Collection;

interface AccountRepositoryInterface
{
    public function findById(int $id): ?Account;

    /**
     * @return Collection<int, Account>
     */
    public function getForUser(int $userId, ?int $familyId = null): Collection;

    /**
     * @return Collection<int, Account>
     */
    public function getByFamily(int $familyId): Collection;

    /**
     * Обновить баланс счёта
     */
    public function updateBalance(Account $account, float $newBalance): Account;

    public function delete(Account $account): bool;

    /**
     * @param array<string, mixed> $data
     */
    public function update(Account $account, array $data): Account;

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Account;

    public function findByIdForUpdate(int $id): ?Account;
}
