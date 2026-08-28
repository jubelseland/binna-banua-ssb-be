<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'string', Rule::in([
                'created_at',
                '-created_at',
                'name',
                '-name',
                'username',
                '-username',
                'email',
                '-email',
                'role',
                '-role',
            ])],
            'role' => ['sometimes', 'string', Rule::in(array_column(UserRole::cases(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'per_page.max' => 'Jumlah data maksimal 100',
            'sort.in' => 'Urutan data tidak valid',
            'role.in' => 'Role user tidak valid',
        ];
    }
}
