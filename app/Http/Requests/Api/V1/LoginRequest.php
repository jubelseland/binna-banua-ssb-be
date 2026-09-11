<?php

namespace App\Http\Requests\Api\V1;

use App\Support\EmailNormalizer;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $login = trim((string) $this->input('login'));

        $this->merge([
            'login' => str_contains($login, '@') ? EmailNormalizer::normalize($login) : $login,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.required' => 'Email atau NISN wajib diisi',
            'login.max' => 'Email atau NISN maksimal 150 karakter',
            'password.required' => 'Password wajib diisi',
        ];
    }
}
