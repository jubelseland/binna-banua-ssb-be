<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScheduleTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'squad_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('squads', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'tournament_team_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('tournament_teams', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'coach_profile_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('coach_profiles', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'day_of_week' => ['sometimes', 'integer', 'min:1', 'max:7'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'location' => ['sometimes', 'nullable', 'string', 'max:150'],
            'starts_on' => ['sometimes', 'date'],
            'ends_on' => ['sometimes', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
