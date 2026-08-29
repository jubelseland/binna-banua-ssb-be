<?php

namespace App\Models;

use Database\Factories\PlayerRegistrationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlayerRegistration extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_REVISION_REQUESTED = 'revision_requested';

    public const STATUS_SELECTION_SCHEDULED = 'selection_scheduled';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_WAITLISTED = 'waitlisted';

    public const STATUS_CONVERTED = 'converted_to_player';

    /** @use HasFactory<PlayerRegistrationFactory> */
    use HasFactory;

    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'age_group_id', 'student_id', 'registration_number', 'status',
        'player_name', 'birth_year', 'gender', 'address', 'medical_notes',
        'guardian_name', 'guardian_relation', 'guardian_phone', 'guardian_email',
        'notes', 'status_token_hash', 'consented_at', 'submitted_at', 'reviewed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
            'medical_notes' => 'encrypted',
            'consented_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return list<string> */
    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT, self::STATUS_SUBMITTED, self::STATUS_UNDER_REVIEW,
            self::STATUS_REVISION_REQUESTED, self::STATUS_SELECTION_SCHEDULED,
            self::STATUS_ACCEPTED, self::STATUS_REJECTED, self::STATUS_WAITLISTED,
            self::STATUS_CONVERTED,
        ];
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

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return HasMany<RegistrationDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class);
    }

    /** @return HasMany<PlayerRegistrationStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(PlayerRegistrationStatusHistory::class);
    }

    /** @return HasMany<StudentActivationToken, $this> */
    public function activationTokens(): HasMany
    {
        return $this->hasMany(StudentActivationToken::class);
    }
}
