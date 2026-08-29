<?php

namespace App\Models;

use Database\Factories\TrainingPeriodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingPeriod extends Model
{
    /** @use HasFactory<TrainingPeriodFactory> */
    use HasFactory;

    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'name', 'start_date', 'end_date', 'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if ($user instanceof User && $user->tenant_id !== null) {
                $query->where('training_periods.tenant_id', $user->tenant_id);
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasMany<Squad, $this> */
    public function squads(): HasMany
    {
        return $this->hasMany(Squad::class);
    }

    /** @return HasMany<TrainingScheduleTemplate, $this> */
    public function scheduleTemplates(): HasMany
    {
        return $this->hasMany(TrainingScheduleTemplate::class);
    }
}
