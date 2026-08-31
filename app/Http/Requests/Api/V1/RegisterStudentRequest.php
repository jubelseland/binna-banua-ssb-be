<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'birth_date' => ['required', 'date'],
            'gender' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string'],
            'nik' => ['nullable', 'string', 'max:30'],
            'nisn' => ['nullable', 'string', 'max:30'],
            'guardians' => ['sometimes', 'array'],
            'guardians.*.name' => ['required_with:guardians', 'string', 'max:150'],
            'guardians.*.relation' => ['required_with:guardians', 'string', 'max:50'],
            'guardians.*.phone' => ['nullable', 'string', 'max:30'],
            'guardians.*.email' => ['nullable', 'email', 'max:150'],
            'documents' => ['sometimes', 'array'],
            'documents.*.document_type' => ['required_with:documents', 'string', 'max:80'],
            'documents.*.file' => ['required_with:documents', 'file', 'max:10240'],
        ];
    }
}
