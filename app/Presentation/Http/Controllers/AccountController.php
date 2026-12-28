<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Account\Actions\CreateAccountAction;
use App\Application\Account\Actions\DeleteAccountAction;
use App\Application\Account\Actions\UpdateAccountAction;
use App\Domain\Account\Contracts\AccountRepositoryInterface;
use App\Domain\Transaction\Contracts\TransactionRepositoryInterface;
use App\Models\Account;
use App\Models\User;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
use App\Presentation\Http\Requests\CreateAccountRequest;
use App\Presentation\Http\Requests\UpdateAccountRequest;
use App\Presentation\Http\Resources\AccountResource;
use App\Presentation\Http\Resources\TransactionResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use InvalidArgumentException;

final readonly class AccountController
{
    use HasAuthenticatedUser;

    public function __construct(
        private AccountRepositoryInterface     $accountRepository,
        private DeleteAccountAction            $deleteAccountAction,
        private UpdateAccountAction            $updateAccountAction,
        private CreateAccountAction            $createAccountAction,
        private TransactionRepositoryInterface $transactionRepository,
    ) {
    }

    /**
     * Список счетов пользователя (личные + семейные)
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->getAuthenticatedUser($request);

        $accounts = $this->accountRepository->getForUser(
            userId: $user->id,
            familyId: $request->query('family_id') ? (int) $request->query('family_id') : null
        );

        return AccountResource::collection($accounts);
    }

    /**
     * Один счёт с балансом и последними транзакциями
     */
    public function show(int $id, Request $request): JsonResource
    {
        $user = $this->getAuthenticatedUser($request);
        $account = $this->accountRepository->findById($id);

        if (!$account) {
            abort(404, 'Счёт не найден');
        }

        $this->authorizeView($account, $user);

        return new AccountResource($account);
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $this->deleteAccountAction->execute($id, $user->id);

            return response()->json(['message' => 'Счёт удалён'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function update(int $id, UpdateAccountRequest $request): AccountResource|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        try {
            $account = $this->updateAccountAction->execute(
                $id,
                $request->validated(),
                $user->id
            );

            return new AccountResource($account);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function store(CreateAccountRequest $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);

        $account = $this->createAccountAction->execute([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'type' => $request->validated('type'),
            'currency' => $request->validated('currency'),
            'balance' => $request->validated('balance', 0),
            'visibility' => $request->validated('visibility'),
            'user_id' => $user->id,
            'family_id' => $request->validated('family_id'),
            'category_id' => $request->validated('category_id'),
        ]);

        return (new AccountResource($account))
            ->response()
            ->setStatusCode(201);
    }

    public function transactions(int $id, Request $request): AnonymousResourceCollection
    {
        $user = $this->getAuthenticatedUser($request);
        $account = $this->accountRepository->findById($id);

        if (!$account) {
            abort(404, 'Счёт не найден');
        }

        $this->authorizeView($account, $user);

        $type = $request->query('type');
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        $validTypes = ['income', 'expense', 'transfer', null];
        if (!in_array($type, $validTypes, true)) {
            abort(400, 'Недопустимый тип транзакции.');
        }

        $transactions = $this->transactionRepository->getByAccount($account->id, $type ?? 'all');

        $paginated = $transactions->forPage(
            (int) $request->query('page', 1),
            $perPage
        );

        return TransactionResource::collection($paginated);
    }

    private function authorizeView(Account $account, User $user): void
    {
        if ($account->user_id === $user->id) {
            return;
        }

        $isFamilyMember = $account->visibility === 'family'
            && $account->family_id !== null
            && $account->family?->members()->where('users.id', $user->id)->exists();

        if (!$isFamilyMember) {
            abort(403, 'Доступ запрещён');
        }
    }
}
