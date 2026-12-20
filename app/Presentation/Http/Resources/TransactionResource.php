<?php

declare(strict_types=1);

namespace App\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Transaction
 */
final class TransactionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'amount' => (string)$this->amount, // Money -> string
            'type' => $this->type,
            'account' => [
                'id' => $this->account->id,
                'name' => $this->account->name,
            ],
            'transfer_to_account' => $this->transferToAccount ? [
                'id' => $this->transferToAccount->id,
                'name' => $this->transferToAccount->name,
            ] : null,
            'expense_category' => $this->whenLoaded('expenseCategory', fn() => $this->expenseCategory ? [
                'id' => $this->expenseCategory->id,
                'name' => $this->expenseCategory->name,
                'color' => $this->expenseCategory->color,
                'icon' => $this->expenseCategory->icon,
            ] : null),
            'income_category' => $this->whenLoaded('incomeCategory', fn() => $this->incomeCategory ? [
                'id' => $this->incomeCategory->id,
                'name' => $this->incomeCategory->name,
                'color' => $this->incomeCategory->color,
                'icon' => $this->incomeCategory->icon,
            ] : null),
            'transaction_date' => $this->transaction_date->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
