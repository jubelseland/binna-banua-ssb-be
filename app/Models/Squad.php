<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Squad extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ['tenant_id', 'age_class_id', 'name', 'code', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function ageClass(): BelongsTo
    {
        return $this->belongsTo(AgeClass::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(StudentSquadMembership::class);
    }

    public function coachAssignments(): HasMany
    {
        return $this->hasMany(CoachSquadAssignment::class);
    }

    public function progressionRulesFrom(): HasMany
    {
        return $this->hasMany(SquadProgressionRule::class, 'from_squad_id');
    }

    public function progressionRulesTo(): HasMany
    {
        return $this->hasMany(SquadProgressionRule::class, 'to_squad_id');
    }

    public function scheduleTemplates(): HasMany
    {
        return $this->hasMany(TrainingScheduleTemplate::class);
    }

    public function trainingSessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }
}
