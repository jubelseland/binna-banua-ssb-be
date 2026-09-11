<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Employee;
use App\Models\EmployeeLeaveRequest;
use App\Models\Student;
use App\Models\StudentLeaveRequest;
use App\Models\TenantSetting;
use App\Models\User;
use App\Support\TenantTimezone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class LeavePolicyService
{
    /** @var list<string> */
    private const STUDENT_ACTIVE_STATUSES = ['submitted', 'coach_approved', 'approved'];

    /** @var list<string> */
    private const EMPLOYEE_ACTIVE_STATUSES = ['submitted', 'approved'];

    public function assertStudentCanSubmit(User $user, Student $student, string $startDate, string $endDate): void
    {
        $settings = $this->settings((string) $student->tenant_id);
        $start = CarbonImmutable::parse($startDate)->startOfDay();
        $end = CarbonImmutable::parse($endDate)->startOfDay();

        $this->assertMinimumNotice($user, $start, (int) $settings->student_leave_min_notice_days);
        $this->assertCooldown(
            StudentLeaveRequest::query()
                ->where('tenant_id', $student->tenant_id)
                ->where('student_id', $student->id),
            'student',
            (int) $settings->student_leave_cooldown_days,
            $user,
        );

        $existing = StudentLeaveRequest::query()
            ->where('tenant_id', $student->tenant_id)
            ->where('student_id', $student->id)
            ->whereIn('status', self::STUDENT_ACTIVE_STATUSES)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->oldest('start_date')
            ->first();

        if ($existing !== null) {
            $this->throwOverlap($existing, $end, 'Pengajuan izin siswa bertabrakan dengan izin yang sudah aktif.');
        }
    }

    public function assertEmployeeCanSubmit(User $user, Employee $employee, string $startDate, string $endDate): void
    {
        $settings = $this->settings((string) $employee->tenant_id);
        $start = CarbonImmutable::parse($startDate)->startOfDay();
        $end = CarbonImmutable::parse($endDate)->startOfDay();

        $this->assertMinimumNotice($user, $start, (int) $settings->employee_leave_min_notice_days);
        $this->assertCooldown(
            EmployeeLeaveRequest::query()
                ->where('tenant_id', $employee->tenant_id)
                ->where('employee_id', $employee->id),
            'employee',
            (int) $settings->employee_leave_cooldown_days,
            $user,
        );

        $existing = EmployeeLeaveRequest::query()
            ->where('tenant_id', $employee->tenant_id)
            ->where('employee_id', $employee->id)
            ->whereIn('status', self::EMPLOYEE_ACTIVE_STATUSES)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->oldest('start_date')
            ->first();

        if ($existing !== null) {
            $this->throwOverlap($existing, $end, 'Pengajuan izin Official atau pelatih bertabrakan dengan izin yang sudah aktif.');
        }
    }

    private function settings(string $tenantId): TenantSetting
    {
        return TenantSetting::query()->firstOrCreate(['tenant_id' => $tenantId]);
    }

    private function assertMinimumNotice(User $user, CarbonImmutable $start, int $minimumNoticeDays): void
    {
        $timezone = TenantTimezone::forUser($user);
        $earliestStart = CarbonImmutable::now($timezone)->startOfDay()->addDays($minimumNoticeDays);

        if ($start->lessThan($earliestStart)) {
            throw new ApiException(
                'LEAVE_MIN_NOTICE',
                'Tanggal mulai izin terlalu dekat dengan tanggal pengajuan.',
                422,
                [
                    'minimum_notice_days' => $minimumNoticeDays,
                    'can_start_on' => $earliestStart->toDateString(),
                ],
            );
        }
    }

    /** @param Builder<StudentLeaveRequest|EmployeeLeaveRequest> $query */
    private function assertCooldown(Builder $query, string $leaveType, int $cooldownDays, User $user): void
    {
        if ($cooldownDays === 0) {
            return;
        }

        $reviewedAtColumn = $leaveType === 'student'
            ? 'COALESCE(admin_reviewed_at, coach_reviewed_at)'
            : 'reviewed_at';
        $latestRejected = $query
            ->where('status', 'rejected')
            ->where(function (Builder $reviewQuery) use ($leaveType): void {
                if ($leaveType === 'student') {
                    $reviewQuery->whereNotNull('admin_reviewed_at')->orWhereNotNull('coach_reviewed_at');

                    return;
                }

                $reviewQuery->whereNotNull('reviewed_at');
            })
            ->select('*')
            ->selectRaw("{$reviewedAtColumn} as rejection_reviewed_at")
            ->orderByDesc('rejection_reviewed_at')
            ->first();

        if ($latestRejected === null || $latestRejected->rejection_reviewed_at === null) {
            return;
        }

        $timezone = TenantTimezone::forUser($user);
        $canSubmitAt = CarbonImmutable::parse((string) $latestRejected->rejection_reviewed_at, 'UTC')
            ->setTimezone($timezone)
            ->addDays($cooldownDays);

        if (CarbonImmutable::now($timezone)->greaterThanOrEqualTo($canSubmitAt)) {
            return;
        }

        throw new ApiException(
            'LEAVE_RESUBMISSION_COOLDOWN',
            'Anda belum dapat mengajukan izin kembali.',
            409,
            [
                'leave_type' => $leaveType,
                'cooldown_days' => $cooldownDays,
                'can_submit_again_at' => $canSubmitAt->toIso8601String(),
            ],
        );
    }

    private function throwOverlap(StudentLeaveRequest | EmployeeLeaveRequest $existing, CarbonImmutable $requestedEnd, string $message): never
    {
        $isApproved = $existing->status === 'approved';

        throw new ApiException(
            'LEAVE_DATE_OVERLAP',
            $isApproved
                ? $message . ' Pengajuan baru dapat dimulai setelah periode tersebut selesai.'
                : $message . ' Tunggu sampai pengajuan tersebut selesai direview.',
            409,
            [
                'existing_leave_id' => (string) $existing->getKey(),
                'existing_status' => $existing->status,
                'existing_start_date' => $existing->start_date?->toDateString(),
                'existing_end_date' => $existing->end_date?->toDateString(),
                'can_submit_again_after' => $isApproved
                    ? ($existing->end_date?->addDay()->toDateString() ?? $requestedEnd->addDay()->toDateString())
                    : null,
            ],
        );
    }
}
