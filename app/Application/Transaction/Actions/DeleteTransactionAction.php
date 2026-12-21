<?php

declare(strict_types=1);

namespace App\Application\Transaction\Actions;

use App\Domain\Account\Contracts\AccountRepositoryInterface;
use App\Domain\Transaction\Contracts\TransactionRepositoryInterface;
use App\Domain\Transaction\Enums\TransactionType;
use App\Domain\Transaction\ValueObjects\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class DeleteTransactionAction
{
    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private AccountRepositoryInterface     $accountRepository,
    )
    {
    }

    public function execute(int $transactionId, int $userId): void
    {
        $transaction = $this->transactionRepository->findById($transactionId);

        if (!$transaction) {
            throw new ModelNotFoundException('Транзакция не найдена.');
        }

        if ($transaction->user_id !== $userId) {
            throw new AuthorizationException('Вы не можете удалить эту транзакцию.');
        }

        $account = $this->accountRepository->findById($transaction->account_id);

        if (!$account) {
            throw new ModelNotFoundException('Счёт, связанный с транзакцией, не найден.');
        }

        $transactionAmount = new Money((float) $transaction->amount, $transaction->currency);

        $newBalance = match ($transaction->type) {
            TransactionType::INCOME => $account->balance->subtract($transactionAmount),
            TransactionType::EXPENSE, TransactionType::TRANSFER => $account->balance->add($transactionAmount),
        };

        $this->accountRepository->updateBalance($account, $newBalance->amount());

        if ($transaction->type === TransactionType::TRANSFER && $transaction->transfer_to_account_id) {
            $targetAccount = $this->accountRepository->findById($transaction->transfer_to_account_id);

            if ($targetAccount) {
                $targetNewBalance = $targetAccount->balance->subtract($transactionAmount);
                $this->accountRepository->updateBalance($targetAccount, $targetNewBalance->amount());
            }
        }


        $this->transactionRepository->delete($transaction);
    }
}
