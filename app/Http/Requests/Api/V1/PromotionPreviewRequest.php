<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromotionPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'training_period_id' => ['sometimes', 'uuid', Rule::exists('training_periods', 'id')->where('tenant_id', $this->user()?->tenant_id)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'training_period_id.exists' => 'Periode latihan tidak ditemukan pada SSB ini.',
        ];
    }
}
