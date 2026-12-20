<?php

declare(strict_types=1);

namespace App\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CreateShoppingListRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'visibility' => ['required', 'string', 'in:private,family'],
            'family_id' => ['nullable', 'integer', 'exists:families,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.min' => 'Название списка должно содержать минимум 2 символа.',
            'visibility.in' => 'Видимость должна быть private или family.',
        ];
    }
}
