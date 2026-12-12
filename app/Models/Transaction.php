<?php

namespace App\Models;

use App\Domain\Transaction\Enums\TransactionType;
use App\Domain\Transaction\ValueObjects\MoneyCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title', 'description', 'amount', 'type', 'transaction_date',
    'account_id', 'expense_category_id', 'income_category_id', 'user_id', 'transfer_to_account_id',
    'idempotency_key', 'fiscal_fingerprint'
])]
class Transaction extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class . ':currency',
            'transaction_date' => 'datetime',
            'account_id' => 'integer',
            'expense_category_id' => 'integer',
            'income_category_id' => 'integer',
            'user_id' => 'integer',
            'transfer_to_account_id' => 'integer',
            // Если есть поле type, добавляем Enum каст:
            'type' => TransactionType::class,
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function incomeCategory(): BelongsTo
    {
        return $this->belongsTo(IncomeCategory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transferToAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'transfer_to_account_id');
    }
}
