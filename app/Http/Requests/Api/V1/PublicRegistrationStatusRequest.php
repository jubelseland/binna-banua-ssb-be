<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class PublicRegistrationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['status_token' => $this->input('status_token', $this->header('X-Registration-Token'))]);
    }

    public function rules(): array
    {
        return ['status_token' => ['required', 'string', 'min:32', 'max:100']];
    }
}
