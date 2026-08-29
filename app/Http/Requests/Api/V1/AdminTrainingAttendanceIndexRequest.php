<?php

namespace App\Http\Requests\Api\V1;

use App\Models\StudentAttendanceEntry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminTrainingAttendanceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
            'squad_id' => ['sometimes', 'uuid'],
            'training_session_id' => ['sometimes', 'uuid'],
            'status' => ['sometimes', 'string', Rule::in(StudentAttendanceEntry::statuses())],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
