<?php

declare(strict_types=1);

namespace App\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateShoppingItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:1', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'quantity' => ['sometimes', 'numeric', 'min:0.01', 'max:99999'],
            'unit' => ['sometimes', 'nullable', 'string', 'in:шт,кг,г,л,мл,уп,piece,kg,g,l,ml,pack'],
            'estimated_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'priority' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.min' => 'Название товара должно содержать минимум 1 символ.',
            'quantity.min' => 'Количество должно быть положительным.',
            'unit.in' => 'Недопустимая единица измерения.',
        ];
    }
}
