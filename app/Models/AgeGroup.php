<?php

namespace App\Models;

use Database\Factories\AgeGroupFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgeGroup extends Model
{
    /** @use HasFactory<AgeGroupFactory> */
    use HasFactory;

    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'code', 'name', 'min_birth_year', 'max_birth_year', 'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'min_birth_year' => 'integer',
            'max_birth_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if ($user instanceof User && $user->tenant_id !== null) {
                $query->where('age_groups.tenant_id', $user->tenant_id);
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

    public function acceptsBirthYear(int $birthYear): bool
    {
        if ($this->min_birth_year !== null && $birthYear < $this->min_birth_year) {
            return false;
        }

        return ! ($this->max_birth_year !== null && $birthYear > $this->max_birth_year);
    }
}
