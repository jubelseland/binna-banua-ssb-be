<?php

namespace App\Http\Requests\Api\V1;

use App\Models\TrainingSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffScheduleIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sort' => ['sometimes', 'string', Rule::in(['session_date', '-session_date', 'start_time', '-start_time'])],
            'squad_id' => ['sometimes', 'uuid'],
            'coach_profile_id' => ['sometimes', 'uuid'],
            'status' => ['sometimes', 'string', Rule::in([
                TrainingSession::STATUS_SCHEDULED,
                TrainingSession::STATUS_CANCELLED,
                TrainingSession::STATUS_COMPLETED,
            ])],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ];
    }
}
