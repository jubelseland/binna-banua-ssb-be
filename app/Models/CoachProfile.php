<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoachProfile extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ['tenant_id', 'employee_id', 'license_number', 'coaching_notes', 'photo_path'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function squadAssignments(): HasMany
    {
        return $this->hasMany(CoachSquadAssignment::class, 'coach_profile_id');
    }

    public function squads(): BelongsToMany
    {
        return $this->belongsToMany(Squad::class, 'coach_squad_assignments', 'coach_profile_id', 'squad_id')
            ->withPivot(['assignment_type', 'starts_at', 'ends_at', 'is_active'])
            ->wherePivot('is_active', true)
            ->wherePivotNull('ends_at')
            ->orderBy('squads.name');
    }

    public function scheduleTemplates(): HasMany
    {
        return $this->hasMany(TrainingScheduleTemplate::class, 'coach_profile_id');
    }

    public function trainingSessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class, 'coach_profile_id');
    }

    public function attendanceEntries(): HasMany
    {
        return $this->hasMany(CoachAttendanceEntry::class, 'coach_profile_id');
    }
}
