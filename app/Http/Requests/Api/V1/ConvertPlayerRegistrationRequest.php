<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertPlayerRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'batch_id' => ['required', 'uuid', Rule::exists('batches', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'player_number' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}
