<?php

namespace App\Models;

use Database\Factories\TrainingScheduleTemplateFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 */
class TrainingScheduleTemplate extends Model
{
    /** @use HasFactory<TrainingScheduleTemplateFactory> */
    use HasFactory;

    use HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
    ];

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'training_period_id', 'squad_id', 'coach_profile_id',
        'day_of_week', 'start_time', 'end_time', 'location', 'starts_on', 'ends_on', 'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if ($user instanceof User && $user->tenant_id !== null) {
                $query->where('training_schedule_templates.tenant_id', $user->tenant_id);
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<TrainingPeriod, $this> */
    public function trainingPeriod(): BelongsTo
    {
        return $this->belongsTo(TrainingPeriod::class);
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

    /** @return HasMany<TrainingSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class, 'schedule_template_id');
    }

    /** @return HasMany<ScheduleException, $this> */
    public function exceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class, 'schedule_template_id');
    }

    public function coversDate(DateTimeInterface $date): bool
    {
        $day = $date->format('Y-m-d');

        if ((int) $date->format('N') !== $this->day_of_week) {
            return false;
        }

        if ($day < $this->starts_on->toDateString()) {
            return false;
        }

        return ! ($this->ends_on !== null && $day > $this->ends_on->toDateString());
    }
}
