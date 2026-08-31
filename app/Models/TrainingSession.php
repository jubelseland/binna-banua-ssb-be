<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingSession extends Model
{
    use HasFactory;
    use HasUuids;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = ['tenant_id', 'schedule_template_id', 'training_period_id', 'squad_id', 'tournament_team_id', 'coach_profile_id', 'session_date', 'start_time', 'end_time', 'location', 'training_focus', 'status', 'attendance_opened_at', 'attendance_opened_by', 'attendance_closed_at', 'notes'];

    protected $casts = ['session_date' => 'date', 'attendance_opened_at' => 'datetime', 'attendance_closed_at' => 'datetime'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function trainingPeriod(): BelongsTo
    {
        return $this->belongsTo(TrainingPeriod::class);
    }

    public function scheduleTemplate(): BelongsTo
    {
        return $this->belongsTo(TrainingScheduleTemplate::class, 'schedule_template_id');
    }

    public function squad(): BelongsTo
    {
        return $this->belongsTo(Squad::class);
    }

    public function tournamentTeam(): BelongsTo
    {
        return $this->belongsTo(TournamentTeam::class);
    }

    public function coachProfile(): BelongsTo
    {
        return $this->belongsTo(CoachProfile::class);
    }

    public function attendanceOpenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendance_opened_by');
    }

    public function studentAttendanceEntries(): HasMany
    {
        return $this->hasMany(StudentAttendanceEntry::class);
    }

    public function coachAttendanceEntries(): HasMany
    {
        return $this->hasMany(CoachAttendanceEntry::class);
    }
}
