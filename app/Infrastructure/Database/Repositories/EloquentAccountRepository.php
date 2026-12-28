<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Repositories;

use App\Domain\Account\Contracts\AccountRepositoryInterface;
use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class EloquentAccountRepository implements AccountRepositoryInterface
{
    public function __construct(private Account $model)
    {
    }

    public function findById(int $id): ?Account
    {
        return $this->model->with(['user', 'family'])->find($id);
    }

    /**
     * @return Collection<int, Account>
     */
    public function getForUser(int $userId, ?int $familyId = null): Collection
    {
        return $this->model->query()
            ->with(['user', 'family'])
            ->where(function (Builder $query) use ($userId, $familyId): void {
                // Личные счета пользователя
                $query->where(function (Builder $q) use ($userId): void {
                    $q->where('user_id', $userId)
                        ->where('visibility', 'private');
                });

                // Семейные счета (строго только тех семей, где состоит пользователь)
                $query->orWhere(function (Builder $q) use ($userId, $familyId): void {
                    $q->where('visibility', 'family')
                        ->whereHas('family.members', function (Builder $memberQuery) use ($userId): void {
                            $memberQuery->where('users.id', $userId);
                        });

                    if ($familyId !== null) {
                        $q->where('family_id', $familyId);
                    }
                });
            })
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @return Collection<int, Account>
     */
    public function getByFamily(int $familyId): Collection
    {
        return $this->model->query()
            ->with(['user', 'family'])
            ->where('family_id', $familyId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function updateBalance(Account $account, float $newBalance): Account
    {
        $account->update(['balance' => $newBalance]);

        return $account->refresh();
    }

    public function delete(Account $account): bool
    {
        return (bool)$account->delete();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(Account $account, array $data): Account
    {
        $account->update($data);

        return $account->refresh();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Account
    {
        return $this->model->create($data);
    }

    public function findByIdForUpdate(int $id): ?Account
    {
        return $this->model->query()->where('id', $id)->lockForUpdate()->first();
    }
}
