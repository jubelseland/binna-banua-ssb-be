<?php

namespace App\Models;

use Database\Factories\StudentAttendanceEntryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $checked_at
 */
class StudentAttendanceEntry extends Model
{
    /** @use HasFactory<StudentAttendanceEntryFactory> */
    use HasFactory;

    use HasUuids;

    public const STATUS_HADIR = 'hadir';

    public const STATUS_TERLAMBAT = 'terlambat';

    public const STATUS_IZIN = 'izin';

    public const STATUS_SAKIT = 'sakit';

    public const STATUS_ALPA = 'alpa';

    public const SOURCE_BARCODE = 'barcode';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_COACH = 'coach';

    public const SOURCE_ADMIN = 'admin';

    /** @return list<string> */
    public static function statuses(): array
    {
        return [
            self::STATUS_HADIR,
            self::STATUS_TERLAMBAT,
            self::STATUS_IZIN,
            self::STATUS_SAKIT,
            self::STATUS_ALPA,
        ];
    }

    /** @return list<string> */
    public static function sources(): array
    {
        return [
            self::SOURCE_BARCODE,
            self::SOURCE_MANUAL,
            self::SOURCE_COACH,
            self::SOURCE_ADMIN,
        ];
    }

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'training_session_id', 'student_id', 'status', 'source',
        'checked_at', 'recorded_by', 'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if ($user instanceof User && $user->tenant_id !== null) {
                $query->where('student_attendance_entries.tenant_id', $user->tenant_id);
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<TrainingSession, $this> */
    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
