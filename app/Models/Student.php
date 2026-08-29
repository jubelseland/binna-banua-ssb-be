<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'user_id',
        'batch_id',
        'player_number',
        'name',
        'birth_year',
        'birthdate',
        'gender',
        'address',
        'photo_url',
        'photo_path',
        'join_date',
        'status',
        'medical_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
            'birthdate' => 'date',
            'join_date' => 'date',
            'medical_notes' => 'encrypted',
        ];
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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Batch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /** @return HasMany<ParentStudent, $this> */
    public function parentLinks(): HasMany
    {
        return $this->hasMany(ParentStudent::class, 'student_id');
    }

    /** @return HasMany<StudentGuardian, $this> */
    public function guardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    /** @return HasOne<PlayerRegistration, $this> */
    public function playerRegistration(): HasOne
    {
        return $this->hasOne(PlayerRegistration::class);
    }

    /** @return HasMany<StudentSquadMembership, $this> */
    public function squadMemberships(): HasMany
    {
        return $this->hasMany(StudentSquadMembership::class);
    }

    /** @return HasMany<StudentAttendanceEntry, $this> */
    public function attendanceEntries(): HasMany
    {
        return $this->hasMany(StudentAttendanceEntry::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'student_id', 'user_id')
            ->withPivot(['relation', 'is_primary_contact'])
            ->withTimestamps();
    }
}
