<?php

namespace App\Models;

use Database\Factories\SquadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|null $active_members_count
 */
class Squad extends Model
{
    /** @use HasFactory<SquadFactory> */
    use HasFactory;

    use HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'active',
    ];

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'age_group_id', 'training_period_id', 'name', 'capacity', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if ($user instanceof User && $user->tenant_id !== null) {
                $query->where('squads.tenant_id', $user->tenant_id);
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<AgeGroup, $this> */
    public function ageGroup(): BelongsTo
    {
        return $this->belongsTo(AgeGroup::class);
    }

    /** @return BelongsTo<TrainingPeriod, $this> */
    public function trainingPeriod(): BelongsTo
    {
        return $this->belongsTo(TrainingPeriod::class);
    }

    /** @return HasMany<StudentSquadMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(StudentSquadMembership::class);
    }

    /** @return HasMany<CoachSquadAssignment, $this> */
    public function coachAssignments(): HasMany
    {
        return $this->hasMany(CoachSquadAssignment::class);
    }

    /** @return HasMany<TrainingScheduleTemplate, $this> */
    public function scheduleTemplates(): HasMany
    {
        return $this->hasMany(TrainingScheduleTemplate::class);
    }

    /** @return HasMany<TrainingSession, $this> */
    public function trainingSessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }
}
