<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScheduleTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'squad_id' => ['sometimes', 'nullable', 'uuid', 'required_without:tournament_team_id', Rule::exists('squads', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'tournament_team_id' => ['sometimes', 'nullable', 'uuid', 'required_without:squad_id', Rule::exists('tournament_teams', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'coach_profile_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('coach_profiles', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'training_period_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('training_periods', 'id')->where('tenant_id', $this->user()?->tenant_id)],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['sometimes', 'nullable', 'string', 'max:150'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'squad_id.exists' => 'Squad tidak ditemukan pada SSB ini.',
            'coach_profile_id.exists' => 'Profil pelatih tidak ditemukan pada SSB ini.',
            'day_of_week.min' => 'Hari harus 1 (Senin) sampai 7 (Minggu).',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }
}
