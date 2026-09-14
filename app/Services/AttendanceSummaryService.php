<?php

namespace App\Services;

use App\Models\CoachAttendanceEntry;
use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\EmployeeAttendanceEntry;
use App\Models\EmployeeLeaveRequest;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\TenantTimezone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class AttendanceSummaryService
{
    /** @return array<string, mixed> */
    public function student(User $user, Student $student, ?string $from = null, ?string $until = null): array
    {
        $range = $this->range($user, $from, $until);
        $sessions = TrainingSession::query()
            ->where('tenant_id', $student->tenant_id)
            ->whereDate('session_date', '>=', $range['from']->toDateString())
            ->whereDate('session_date', '<=', $range['until']->toDateString())
            ->where('status', '!=', TrainingSession::STATUS_CANCELLED)
            ->whereHas('squad.memberships', fn(Builder $membership): Builder => $membership
                ->where('student_id', $student->id)
                ->where('status', 'active'))
            ->pluck('id');
        $statuses = StudentAttendanceEntry::query()
            ->where('tenant_id', $student->tenant_id)
            ->where('student_id', $student->id)
            ->whereIn('training_session_id', $sessions)
            ->pluck('status', 'training_session_id');

        return $this->summary($range, $sessions->count(), $statuses->values()->all(), [
            'present' => ['hadir'],
            'late' => ['terlambat'],
            'excused' => ['izin', 'sakit'],
            'absent' => ['alpa'],
        ], $sessions->count() - $statuses->count());
    }

    /** @return array<string, mixed> */
    public function coach(User $user, CoachProfile $coach, ?string $from = null, ?string $until = null): array
    {
        $range = $this->range($user, $from, $until);
        $sessions = TrainingSession::query()
            ->where('tenant_id', $coach->tenant_id)
            ->whereDate('session_date', '>=', $range['from']->toDateString())
            ->whereDate('session_date', '<=', $range['until']->toDateString())
            ->where('status', '!=', TrainingSession::STATUS_CANCELLED)
            ->where(function (Builder $query) use ($coach): void {
                $query
                    ->where('coach_profile_id', $coach->id)
                    ->orWhereHas('squad.coachAssignments', fn(Builder $assignment): Builder => $assignment
                        ->where('coach_profile_id', $coach->id)
                        ->where('is_active', true))
                    ->orWhereHas('tournamentTeam.squad.coachAssignments', fn(Builder $assignment): Builder => $assignment
                        ->where('coach_profile_id', $coach->id)
                        ->where('is_active', true));
            })
            ->pluck('id');
        $statuses = CoachAttendanceEntry::query()
            ->where('tenant_id', $coach->tenant_id)
            ->where('coach_profile_id', $coach->id)
            ->whereIn('training_session_id', $sessions)
            ->pluck('status', 'training_session_id');

        return $this->summary($range, $sessions->count(), $statuses->values()->all(), [
            'present' => ['present'],
            'late' => ['late'],
            'excused' => ['excused'],
            'absent' => ['absent'],
        ], $sessions->count() - $statuses->count());
    }

    /** @return array<string, mixed> */
    public function employee(User $user, Employee $employee, ?string $from = null, ?string $until = null): array
    {
        $range = $this->range($user, $from, $until);
        $effectiveFrom = $range['from'];
        if ($employee->join_date !== null) {
            $joinDate = CarbonImmutable::parse($employee->join_date->toDateString(), $effectiveFrom->getTimezone());
            if ($joinDate->greaterThan($effectiveFrom)) {
                $effectiveFrom = $joinDate;
            }
        }

        $entries = EmployeeAttendanceEntry::query()
            ->where('tenant_id', $employee->tenant_id)
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', '>=', $effectiveFrom->toDateString())
            ->whereDate('attendance_date', '<=', $range['until']->toDateString())
            ->get(['attendance_date', 'status'])
            ->keyBy(fn(EmployeeAttendanceEntry $entry): string => $entry->attendance_date->toDateString());
        $approvedLeaves = EmployeeLeaveRequest::query()
            ->where('tenant_id', $employee->tenant_id)
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $range['until']->toDateString())
            ->whereDate('end_date', '>=', $effectiveFrom->toDateString())
            ->get(['start_date', 'end_date']);
        $statuses = [];
        $cursor = $effectiveFrom;

        // untuk weekday

        // while ($cursor->lessThanOrEqualTo($range['until'])) {
        //     if ($cursor->isWeekday()) {
        //         $date = $cursor->toDateString();
        //         $entry = $entries->get($date);

        //         if ($entry !== null) {
        //             $statuses[] = $entry->status;
        //         } elseif ($approvedLeaves->contains(fn (EmployeeLeaveRequest $leave): bool => $date >= $leave->start_date->toDateString() && $date <= $leave->end_date->toDateString())) {
        //             $statuses[] = 'excused';
        //         } else {
        //             $statuses[] = 'absent';
        //         }
        //     }

        //     $cursor = $cursor->addDay();
        // }

        //  untuk all day
        while ($cursor->lessThanOrEqualTo($range['until'])) {
            $date = $cursor->toDateString();
            $entry = $entries->get($date);

            if ($entry !== null) {
                $statuses[] = $entry->status;
            } elseif ($approvedLeaves->contains(
                fn (EmployeeLeaveRequest $leave): bool =>
                $date >= $leave->start_date->toDateString()
                    && $date <= $leave->end_date->toDateString()
            )) {
                $statuses[] = 'excused';
            } else {
                $statuses[] = 'absent';
            }

            $cursor = $cursor->addDay();
        }

        return $this->summary([
            'from' => $effectiveFrom,
            'until' => $range['until'],
        ], count($statuses), $statuses, [
            'present' => ['present'],
            'late' => ['late'],
            'excused' => ['excused'],
            'absent' => ['absent'],
        ]);
    }

    /** @return array{from: CarbonImmutable, until: CarbonImmutable} */
    private function range(User $user, ?string $from, ?string $until): array
    {
        $timezone = TenantTimezone::forUser($user);
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $rangeFrom = filled($from)
            ? CarbonImmutable::parse($from, $timezone)->startOfDay()
            : $today->startOfMonth();
        $rangeUntil = filled($until)
            ? CarbonImmutable::parse($until, $timezone)->startOfDay()
            : $today;

        return [
            'from' => $rangeFrom,
            'until' => $rangeUntil->greaterThan($today) ? $today : $rangeUntil,
        ];
    }

    /**
     * @param  array{from: CarbonImmutable, until: CarbonImmutable}  $range
     * @param  list<string>  $statuses
     * @param  array{present: list<string>, late: list<string>, excused: list<string>, absent: list<string>}  $statusMap
     * @return array<string, mixed>
     */
    private function summary(array $range, int $total, array $statuses, array $statusMap, int $missing = 0): array
    {
        $present = $this->countStatuses($statuses, $statusMap['present']);
        $late = $this->countStatuses($statuses, $statusMap['late']);
        $excused = $this->countStatuses($statuses, $statusMap['excused']);
        $absent = $this->countStatuses($statuses, $statusMap['absent']) + max(0, $missing);
        $attended = $present + $late;
        $eligible = max(0, $total - $excused);
        $percentage = $eligible > 0 ? round(($attended / $eligible) * 100, 1) : 0.0;

        return [
            'period' => [
                'from' => $range['from']->toDateString(),
                'until' => $range['until']->toDateString(),
            ],
            'percentage' => $percentage,
            'percentage_formatted' => number_format($percentage, 1, '.', '') . '%',
            'total' => $total,
            'eligible' => $eligible,
            'attended' => $attended,
            'present' => $present,
            'late' => $late,
            'excused' => $excused,
            'absent' => $absent,
        ];
    }

    /** @param list<string> $statuses @param list<string> $expected */
    private function countStatuses(array $statuses, array $expected): int
    {
        return count(array_filter($statuses, static fn(string $status): bool => in_array($status, $expected, true)));
    }
}
