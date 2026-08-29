<?php

namespace App\Http\Requests\Api\V1;

use App\Models\ScheduleException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScheduleExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in([
                ScheduleException::TYPE_CANCEL,
                ScheduleException::TYPE_RESCHEDULE,
                ScheduleException::TYPE_RELOCATE,
                ScheduleException::TYPE_SUBSTITUTE_COACH,
                ScheduleException::TYPE_EXTRA_SESSION,
            ])],
            'schedule_template_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('training_schedule_templates', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'training_session_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('training_sessions', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'squad_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('squads', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'coach_profile_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('coach_profiles', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'applies_on' => ['required', 'date'],
            'start_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'end_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'location' => ['sometimes', 'nullable', 'string', 'max:150'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.in' => 'Jenis exception tidak dikenali.',
            'applies_on.required' => 'Tanggal terdampak wajib diisi.',
        ];
    }
}
