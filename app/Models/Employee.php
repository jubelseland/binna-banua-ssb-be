<?php

namespace App\Models;

use App\Services\NameCodeGenerator;
use App\Support\EmployeePhotoStorage;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ['tenant_id', 'user_id', 'employee_number', 'nik', 'ktp_number', 'kta_number', 'full_name', 'phone', 'address', 'birth_date', 'birth_place', 'gender', 'religion', 'join_date', 'employment_status', 'is_active', 'photo_path'];

    protected $casts = ['birth_date' => 'date', 'join_date' => 'date', 'is_active' => 'boolean'];

    protected ?string $oldPhotoPathPendingDeletion = null;

    protected static function booted(): void
    {
        static::creating(function (Employee $employee): void {
            if (! filled($employee->employee_number)) {
                $employee->employee_number = app(NameCodeGenerator::class)->generate(
                    static::class,
                    $employee->full_name,
                    $employee->tenant_id,
                    'employee_number',
                    50,
                );
            }
        });

        static::updating(function (Employee $employee): void {
            if ($employee->isDirty('photo_path')) {
                $employee->oldPhotoPathPendingDeletion = $employee->getRawOriginal('photo_path');
            }
        });

        static::updated(function (Employee $employee): void {
            EmployeePhotoStorage::delete($employee->oldPhotoPathPendingDeletion);
        });

        static::deleted(function (Employee $employee): void {
            EmployeePhotoStorage::delete($employee->getRawOriginal('photo_path'));
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coachProfile(): HasOne
    {
        return $this->hasOne(CoachProfile::class);
    }

    public function attendanceEntries(): HasMany
    {
        return $this->hasMany(EmployeeAttendanceEntry::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(EmployeeLeaveRequest::class);
    }

    public function hasRelatedRecords(): bool
    {
        return $this->coachProfile()->exists()
            || $this->attendanceEntries()->exists()
            || $this->leaveRequests()->exists();
    }

    public function deletionRestrictionMessage(): string
    {
        return 'Ada data terkait Official. Data tidak dapat dihapus; nonaktifkan Official.';
    }
}
