<?php

namespace App\Models;

use Database\Factories\ScheduleExceptionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleException extends Model
{
    /** @use HasFactory<ScheduleExceptionFactory> */
    use HasFactory;

    use HasUuids;

    public const TYPE_CANCEL = 'cancel';

    public const TYPE_RESCHEDULE = 'reschedule';

    public const TYPE_RELOCATE = 'relocate';

    public const TYPE_SUBSTITUTE_COACH = 'substitute_coach';

    public const TYPE_EXTRA_SESSION = 'extra_session';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPLIED = 'applied';

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => self::STATUS_APPLIED,
    ];

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'schedule_template_id', 'training_session_id', 'squad_id', 'coach_profile_id',
        'type', 'applies_on', 'start_time', 'end_time', 'location', 'status', 'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'applies_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if ($user instanceof User && $user->tenant_id !== null) {
                $query->where('schedule_exceptions.tenant_id', $user->tenant_id);
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<TrainingScheduleTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(TrainingScheduleTemplate::class, 'schedule_template_id');
    }

    /** @return BelongsTo<TrainingSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    /** @return BelongsTo<Squad, $this> */
    public function squad(): BelongsTo
    {
        return $this->belongsTo(Squad::class);
    }

    /** @return BelongsTo<CoachProfile, $this> */
    public function coachProfile(): BelongsTo
    {
        return $this->belongsTo(CoachProfile::class);
    }
}
