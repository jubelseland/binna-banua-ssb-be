<?php

namespace App\Http\Requests\Api\V1;

use App\Models\PlayerRegistration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlayerRegistrationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(array_diff(PlayerRegistration::statuses(), [PlayerRegistration::STATUS_DRAFT, PlayerRegistration::STATUS_CONVERTED]))],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000', 'required_if:status,' . PlayerRegistration::STATUS_REJECTED, 'required_if:status,' . PlayerRegistration::STATUS_REVISION_REQUESTED],
        ];
    }
}
