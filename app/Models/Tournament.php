<?php

namespace App\Models;

use Database\Factories\TournamentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    /** @use HasFactory<TournamentFactory> */
    use HasFactory;

    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'parent_tournament_id', 'name', 'location', 'age_category',
        'start_date', 'end_date', 'description', 'external_source', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if (! $user instanceof User || $user->tenant_id === null) {
                return;
            }

            $query->where('tenant_id', $user->tenant_id);
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Tournament, $this> */
    public function parentTournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class, 'parent_tournament_id');
    }

    /** @return HasMany<Tournament, $this> */
    public function childTournaments(): HasMany
    {
        return $this->hasMany(Tournament::class, 'parent_tournament_id');
    }

    /** @return HasMany<TournamentParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(TournamentParticipant::class);
    }

    /** @return HasMany<TournamentResult, $this> */
    public function results(): HasMany
    {
        return $this->hasMany(TournamentResult::class);
    }
}
