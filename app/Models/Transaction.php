<?php

namespace App\Models;

use App\Domain\Transaction\Enums\TransactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $title
 * @property TransactionType $type
 * @property string $amount
 * @property string $currency
 * @property string|null $description
 * @property int $account_id
 * @property int|null $transfer_to_account_id
 * @property int|null $expense_category_id
 * @property int|null $income_category_id
 * @property int $user_id
 * @property \Carbon\Carbon $transaction_date
 * @property string|null $idempotency_key
 * @property string|null $fiscal_fingerprint
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 *
 * @property-read User $user
 * @property-read Account $account
 * @property-read Account|null $transferToAccount
 * @property-read ExpenseCategory|null $expenseCategory
 * @property-read IncomeCategory|null $incomeCategory
 */

#[Fillable([
    'title',
    'description',
    'amount',
    'currency',
    'type',
    'account_id',
    'transfer_to_account_id',
    'expense_category_id',
    'income_category_id',
    'user_id',
    'transaction_date',
    'idempotency_key',
    'fiscal_fingerprint',
])]
class Transaction extends Model
{
    /**
     * @return string[]
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'datetime',
            'type' => TransactionType::class,
            'account_id' => 'integer',
            'transfer_to_account_id' => 'integer',
            'expense_category_id' => 'integer',
            'income_category_id' => 'integer',
            'user_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function transferToAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'transfer_to_account_id');
    }

    /**
     * @return BelongsTo<ExpenseCategory, $this>
     */
    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    /**
     * @return BelongsTo<IncomeCategory, $this>
     */
    public function incomeCategory(): BelongsTo
    {
        return $this->belongsTo(IncomeCategory::class);
    }
}
