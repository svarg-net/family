<?php

declare(strict_types=1);

namespace App\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'parent_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'monthly_budget' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'family_id' => ['nullable', 'integer', 'exists:families,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.min' => 'Название категории должно содержать минимум 2 символа.',
            'color.regex' => 'Цвет должен быть в формате HEX (например, #FF6B6B).',
            'monthly_budget.min' => 'Бюджет не может быть отрицательным.',
        ];
    }
}
