<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Transaction\Actions\CreateTransactionAction;
use App\Application\Transaction\Actions\DeleteTransactionAction;
use App\Application\Transaction\Actions\UpdateTransactionAction;
use App\Application\Transaction\DTOs\CreateTransactionData;
use App\Application\Transaction\DTOs\UpdateTransactionData;
use App\Domain\Transaction\Contracts\TransactionRepositoryInterface;
use App\Domain\Transaction\Enums\TransactionType;
use App\Domain\Transaction\ValueObjects\Money;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
use App\Presentation\Http\Requests\CreateTransactionRequest;
use App\Presentation\Http\Requests\UpdateTransactionRequest;
use App\Presentation\Http\Resources\TransactionResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use InvalidArgumentException;

final readonly class TransactionController
{
    use HasAuthenticatedUser;

    public function __construct(
        private CreateTransactionAction        $createTransactionAction,
        private TransactionRepositoryInterface $transactionRepository,
        private DeleteTransactionAction        $deleteTransactionAction,
        private UpdateTransactionAction        $updateTransactionAction,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->getAuthenticatedUser($request);
        $type = $request->query('type');
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        $transactions = $this->transactionRepository->getByUser(
            userId: $user->id,
            type: is_string($type) ? $type : null,
            perPage: $perPage,
        );

        return TransactionResource::collection($transactions);
    }

    public function show(int $id, Request $request): JsonResource
    {
        $user = $this->getAuthenticatedUser($request);
        $transaction = $this->transactionRepository->findById($id);

        if (!$transaction) {
            abort(404, 'Транзакция не найдена');
        }

        if ($transaction->user_id !== $user->id) {
            abort(403, 'Доступ запрещён');
        }

        $transaction->load(['account', 'transferToAccount', 'expenseCategory', 'incomeCategory']);

        return new TransactionResource($transaction);
    }

    public function store(CreateTransactionRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $dto = new CreateTransactionData(
                title: $request->validated('title'),
                description: $request->validated('description'),
                amount: new Money(
                    (float) $request->validated('amount'),
                    $request->validated('currency')
                ),
                type: TransactionType::from($request->validated('type')),
                accountId: $request->validated('account_id'),
                transferToAccountId: $request->validated('transfer_to_account_id'),
                expenseCategoryId: $request->validated('expense_category_id'),
                incomeCategoryId: $request->validated('income_category_id'),
                user: $user,
                transactionDate: $request->validated('transaction_date')
                    ? new \DateTimeImmutable($request->validated('transaction_date'))
                    : null,
                idempotencyKey: $request->validated('idempotency_key'),
                fiscalFingerprint: $request->validated('fiscal_fingerprint'),
            );

            $transaction = $this->createTransactionAction->execute($dto);
            $transaction->load(['account', 'transferToAccount', 'expenseCategory', 'incomeCategory']);

            return (new TransactionResource($transaction))
                ->response()
                ->setStatusCode(201);
        } catch (InvalidArgumentException $e) {
            if (str_contains($e->getMessage(), 'Этот чек уже был добавлен')) {
                return response()->json(['message' => $e->getMessage()], 409);
            }
            return response()->json(['message' => $e->getMessage()], 400);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $this->deleteTransactionAction->execute($id, $user->id);

            return response()->json(['message' => 'Транзакция удалена'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    public function update(int $id, UpdateTransactionRequest $request): TransactionResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $dto = new UpdateTransactionData(
                title: $request->validated('title'),
                description: $request->validated('description'),
                amount: $request->validated('amount') !== null
                    ? new Money((float) $request->validated('amount'), $request->validated('currency', 'RUB'))
                    : null,
                type: $request->validated('type')
                    ? TransactionType::from($request->validated('type'))
                    : null,
                accountId: $request->validated('account_id'),
                transferToAccountId: $request->validated('transfer_to_account_id'),
                expenseCategoryId: $request->validated('expense_category_id'),
                incomeCategoryId: $request->validated('income_category_id'),
                transactionDate: $request->validated('transaction_date')
                    ? new \DateTimeImmutable($request->validated('transaction_date'))
                    : null,
            );

            $transaction = $this->updateTransactionAction->execute($id, $dto, $user->id);
            $transaction->load(['account', 'transferToAccount', 'expenseCategory', 'incomeCategory']);

            return new TransactionResource($transaction);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
