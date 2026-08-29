<?php

namespace App\Http\Requests\Api\V1;

use App\Models\ScheduleException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScheduleExceptionIndexRequest extends FormRequest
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
            'type' => ['sometimes', 'string', Rule::in([
                ScheduleException::TYPE_CANCEL,
                ScheduleException::TYPE_RESCHEDULE,
                ScheduleException::TYPE_RELOCATE,
                ScheduleException::TYPE_SUBSTITUTE_COACH,
                ScheduleException::TYPE_EXTRA_SESSION,
            ])],
            'squad_id' => ['sometimes', 'uuid'],
        ];
    }
}
