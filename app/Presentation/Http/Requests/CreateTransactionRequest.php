<?php

declare(strict_types=1);

namespace App\Presentation\Http\Requests;

use App\Domain\Transaction\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $typeRules = implode(',', array_column(TransactionType::cases(), 'value'));

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'type' => ['required', 'string', 'in:' . $typeRules],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'transfer_to_account_id' => ['nullable', 'integer', 'exists:accounts,id', 'different:account_id'],
            'transaction_date' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'uuid'],
            'fiscal_fingerprint' => ['nullable', 'string', 'max:100'],
            'expense_category_id' => [
                'nullable',
                'integer',
                'exists:expense_categories,id',
                'required_if:type,expense',
                'prohibited_if:type,income',
                'prohibited_if:type,transfer'
            ],
            'income_category_id' => [
                'nullable',
                'integer',
                'exists:income_categories,id',
                'required_if:type,income',
                'prohibited_if:type,expense',
                'prohibited_if:type,transfer'
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'transfer_to_account_id.different' => 'Нельзя перевести средства на тот же счёт.',
            'amount.min' => 'Сумма транзакции должна быть положительной.',
            'expense_category_id.required_if' => 'Для расхода необходимо выбрать категорию расходов.',
            'income_category_id.required_if' => 'Для дохода необходимо выбрать категорию доходов.',
            'expense_category_id.prohibited_if' => 'Категория расходов не может быть указана для этого типа транзакции.',
            'income_category_id.prohibited_if' => 'Категория доходов не может быть указана для этого типа транзакции.',
        ];
    }
}
