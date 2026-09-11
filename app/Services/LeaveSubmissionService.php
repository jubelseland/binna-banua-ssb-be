<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeLeaveRequest;
use App\Models\Student;
use App\Models\StudentLeaveRequest;
use App\Models\User;
use App\Support\DocumentStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final class LeaveSubmissionService
{
    public function __construct(
        private readonly LeavePolicyService $policy,
        private readonly NotificationService $notifications,
    ) {}

    /** @param array<string, mixed> $data */
    public function submitStudent(User $user, Student $student, array $data): StudentLeaveRequest
    {
        $leave = DB::transaction(function () use ($user, $student, $data): StudentLeaveRequest {
            $student = Student::query()
                ->where('tenant_id', $user->tenant_id)
                ->whereKey($student->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->policy->assertStudentCanSubmit($user, $student, (string) $data['start_date'], (string) $data['end_date']);
            $attachment = $data['attachment'] ?? null;
            $leave = StudentLeaveRequest::query()->create([
                'tenant_id' => $student->tenant_id,
                'student_id' => $student->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'reason' => $data['reason'],
                'attachment_path' => $attachment instanceof UploadedFile
                    ? DocumentStorage::store($attachment, 'students/leaves')
                    : null,
                'status' => 'submitted',
            ]);

            return $leave;
        });

        $this->notifications->createForUsers(
            $this->notifications->studentReviewers($student),
            'student_leave_submitted',
            ['id' => 'Pengajuan izin siswa baru', 'en' => 'New student leave request'],
            ['id' => $student->name . ' mengajukan izin dari ' . $leave->start_date->toDateString() . ' sampai ' . $leave->end_date->toDateString() . '.', 'en' => $student->name . ' submitted a leave request from ' . $leave->start_date->toDateString() . ' to ' . $leave->end_date->toDateString() . '.'],
            ['student_leave_id' => (string) $leave->id, 'student_id' => (string) $student->id, 'status' => $leave->status],
            $leave,
        );

        return $leave;
    }

    /** @param array<string, mixed> $data */
    public function submitEmployee(User $user, Employee $employee, array $data): EmployeeLeaveRequest
    {
        $leave = DB::transaction(function () use ($user, $employee, $data): EmployeeLeaveRequest {
            $employee = Employee::query()
                ->where('tenant_id', $user->tenant_id)
                ->whereKey($employee->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->policy->assertEmployeeCanSubmit($user, $employee, (string) $data['start_date'], (string) $data['end_date']);
            $attachment = $data['attachment'] ?? null;
            if (is_string($attachment) && filled($attachment)) {
                DocumentStorage::assertManagedPath($attachment, 'employees/leaves');
            }
            $leave = EmployeeLeaveRequest::query()->create([
                'tenant_id' => $employee->tenant_id,
                'employee_id' => $employee->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'reason' => $data['reason'],
                'attachment_path' => $attachment instanceof UploadedFile
                    ? DocumentStorage::store($attachment, 'employees/leaves')
                    : $attachment,
                'status' => 'submitted',
            ]);

            return $leave;
        });

        $this->notifications->createForUsers(
            $this->notifications->admins((string) $user->tenant_id),
            'employee_leave_submitted',
            ['id' => 'Pengajuan izin Official baru', 'en' => 'New employee leave request'],
            ['id' => $employee->full_name . ' mengajukan izin.', 'en' => $employee->full_name . ' submitted a leave request.'],
            ['employee_leave_id' => (string) $leave->id, 'employee_id' => (string) $employee->id, 'status' => $leave->status],
            $leave,
        );

        return $leave;
    }
}
