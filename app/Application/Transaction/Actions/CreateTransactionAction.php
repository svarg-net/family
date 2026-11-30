<?php

declare(strict_types=1);

namespace App\Application\Transaction\Actions;

use App\Application\Transaction\DTOs\CreateTransactionData;
use App\Domain\Account\Contracts\AccountRepositoryInterface;
use App\Domain\Transaction\Contracts\TransactionRepositoryInterface;
use App\Domain\Transaction\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class CreateTransactionAction
{
    public function __construct(
        private AccountRepositoryInterface     $accountRepository,
        private TransactionRepositoryInterface $transactionRepository,
    )
    {
    }

    /**
     * @throws ModelNotFoundException Если счёт не найден
     * @throws InvalidArgumentException Если баланс не может уйти в минус или чек уже загружен
     */
    public function execute(CreateTransactionData $data): Transaction
    {
        if ($data->idempotencyKey !== null) {
            $existing = $this->transactionRepository->findByIdempotencyKey($data->idempotencyKey);
            if ($existing !== null) {
                return $existing;
            }
        }

        if ($data->type === TransactionType::TRANSFER && $data->accountId === $data->transferToAccountId) {
            throw new InvalidArgumentException('Нельзя выполнить перевод на тот же самый счёт.');
        }

        try {
            return DB::transaction(function () use ($data): Transaction {
                if ($data->type === TransactionType::TRANSFER && $data->transferToAccountId !== null) {
                    if ($data->accountId < $data->transferToAccountId) {
                        $account = $this->accountRepository->findByIdForUpdate($data->accountId);
                        $targetAccount = $this->accountRepository->findByIdForUpdate($data->transferToAccountId);
                    } else {
                        $targetAccount = $this->accountRepository->findByIdForUpdate($data->transferToAccountId);
                        $account = $this->accountRepository->findByIdForUpdate($data->accountId);
                    }
                } else {
                    $account = $this->accountRepository->findByIdForUpdate($data->accountId);
                    $targetAccount = null;
                }

                if (!$account) {
                    throw new ModelNotFoundException('Исходный счёт не найден.');
                }

                if ($account->balance->currency() !== $data->amount->currency()) {
                    throw new InvalidArgumentException(
                        "Валюта транзакции ({$data->amount->currency()}) не совпадает с валютой счёта ({$account->balance->currency()})."
                    );
                }

                if ($data->type === TransactionType::TRANSFER) {
                    if (!$targetAccount) {
                        throw new ModelNotFoundException('Целевой счёт для перевода не найден.');
                    }

                    if ($targetAccount->balance->currency() !== $data->amount->currency()) {
                        throw new InvalidArgumentException(
                            "Валюта целевого счёта ({$targetAccount->balance->currency()}) не совпадает с валютой транзакции."
                        );
                    }
                }

                $newBalance = match ($data->type) {
                    TransactionType::INCOME => $account->balance->add($data->amount),
                    TransactionType::EXPENSE, TransactionType::TRANSFER => $account->balance->subtract($data->amount),
                };

                if (!$account->allowsNegativeBalance() && $newBalance->isNegative()) {
                    throw new InvalidArgumentException(
                        "Счёт '{$account->name}' не может иметь отрицательный баланс. Текущий баланс: {$account->balance}, после операции: {$newBalance}."
                    );
                }

                // 3. Сначала создаем транзакцию (если сработает UNIQUE индекс — транзакция откатится до списания)
                $transaction = $this->transactionRepository->create($data->toEloquentArray());

                // 4. Обновляем балансы счетов
                $this->accountRepository->updateBalance($account, $newBalance->amount());

                if ($data->type === TransactionType::TRANSFER && $targetAccount !== null) {
                    $targetNewBalance = $targetAccount->balance->add($data->amount);
                    $this->accountRepository->updateBalance($targetAccount, $targetNewBalance->amount());
                }

                return $transaction;
            });
        } catch (QueryException $e) {
            // PostgreSQL код 23505 = unique_violation (транзакция БД к этому моменту уже откатилась!)
            if ($e->getCode() === '23505') {
                if ($data->idempotencyKey !== null) {
                    $existing = $this->transactionRepository->findByIdempotencyKey($data->idempotencyKey);
                    if ($existing !== null) {
                        return $existing;
                    }
                }

                if ($data->fiscalFingerprint !== null) {
                    throw new InvalidArgumentException(
                        'Этот чек уже был добавлен в бюджет ранее.'
                    );
                }
            }

            throw $e;
        }
    }
}
