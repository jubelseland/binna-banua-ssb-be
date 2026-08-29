<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyRegistrationDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'verification_status' => ['required', 'string', 'in:verified,rejected,revision_requested'],
            'verification_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
