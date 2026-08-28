<?php

namespace App\Models;

use Database\Factories\CoachSquadAssignmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachSquadAssignment extends Model
{
    /** @use HasFactory<CoachSquadAssignmentFactory> */
    use HasFactory;

    use HasUuids;

    public const TYPE_HEAD = 'head';

    public const TYPE_ASSISTANT = 'assistant';

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'squad_id', 'coach_profile_id', 'assignment_type', 'starts_at', 'ends_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if ($user instanceof User && $user->tenant_id !== null) {
                $query->where('coach_squad_assignments.tenant_id', $user->tenant_id);
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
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

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('ends_at');
    }
}
