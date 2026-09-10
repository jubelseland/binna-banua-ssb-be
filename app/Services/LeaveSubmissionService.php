<?php

namespace App\Services;

use App\Exceptions\ApiException;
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

    /**
     * @param  array<string, mixed>  $data
     * @return array{leave: StudentLeaveRequest, replayed: bool}
     */
    public function submitStudent(User $user, Student $student, array $data, string $idempotencyKey): array
    {
        $result = DB::transaction(function () use ($user, $student, $data, $idempotencyKey): array {
            $student = Student::query()
                ->where('tenant_id', $user->tenant_id)
                ->whereKey($student->id)
                ->lockForUpdate()
                ->firstOrFail();
            $hash = $this->payloadHash($data);
            $existing = StudentLeaveRequest::query()
                ->where('tenant_id', $student->tenant_id)
                ->where('student_id', $student->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                $this->assertSameIdempotentPayload($existing->idempotency_hash, $hash);

                return ['leave' => $existing, 'replayed' => true];
            }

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
                'idempotency_key' => $idempotencyKey,
                'idempotency_hash' => $hash,
                'status' => 'submitted',
            ]);

            return ['leave' => $leave, 'replayed' => false];
        });

        if (! $result['replayed']) {
            $leave = $result['leave'];
            $this->notifications->createForUsers(
                $this->notifications->studentReviewers($student),
                'student_leave_submitted',
                ['id' => 'Pengajuan izin siswa baru', 'en' => 'New student leave request'],
                ['id' => $student->name . ' mengajukan izin dari ' . $leave->start_date->toDateString() . ' sampai ' . $leave->end_date->toDateString() . '.', 'en' => $student->name . ' submitted a leave request from ' . $leave->start_date->toDateString() . ' to ' . $leave->end_date->toDateString() . '.'],
                ['student_leave_id' => (string) $leave->id, 'student_id' => (string) $student->id, 'status' => $leave->status],
                $leave,
            );
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{leave: EmployeeLeaveRequest, replayed: bool}
     */
    public function submitEmployee(User $user, Employee $employee, array $data, string $idempotencyKey): array
    {
        $result = DB::transaction(function () use ($user, $employee, $data, $idempotencyKey): array {
            $employee = Employee::query()
                ->where('tenant_id', $user->tenant_id)
                ->whereKey($employee->id)
                ->lockForUpdate()
                ->firstOrFail();
            $hash = $this->payloadHash($data);
            $existing = EmployeeLeaveRequest::query()
                ->where('tenant_id', $employee->tenant_id)
                ->where('employee_id', $employee->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                $this->assertSameIdempotentPayload($existing->idempotency_hash, $hash);

                return ['leave' => $existing, 'replayed' => true];
            }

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
                'idempotency_key' => $idempotencyKey,
                'idempotency_hash' => $hash,
                'status' => 'submitted',
            ]);

            return ['leave' => $leave, 'replayed' => false];
        });

        if (! $result['replayed']) {
            $leave = $result['leave'];
            $this->notifications->createForUsers(
                $this->notifications->admins((string) $user->tenant_id),
                'employee_leave_submitted',
                ['id' => 'Pengajuan izin Official baru', 'en' => 'New employee leave request'],
                ['id' => $employee->full_name . ' mengajukan izin.', 'en' => $employee->full_name . ' submitted a leave request.'],
                ['employee_leave_id' => (string) $leave->id, 'employee_id' => (string) $employee->id, 'status' => $leave->status],
                $leave,
            );
        }

        return $result;
    }

    /** @param array<string, mixed> $data */
    private function payloadHash(array $data): string
    {
        $attachment = $data['attachment'] ?? null;
        $attachmentFingerprint = null;

        if ($attachment instanceof UploadedFile) {
            $path = $attachment->getRealPath();
            $attachmentFingerprint = [
                'name' => $attachment->getClientOriginalName(),
                'size' => $attachment->getSize(),
                'mime' => $attachment->getMimeType(),
                'contents' => is_string($path) && is_file($path) ? hash_file('sha256', $path) : null,
            ];
        }

        return hash('sha256', (string) json_encode([
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'reason' => $data['reason'] ?? null,
            'attachment' => $attachmentFingerprint,
        ], JSON_THROW_ON_ERROR));
    }

    private function assertSameIdempotentPayload(?string $existingHash, string $hash): void
    {
        if ($existingHash === $hash) {
            return;
        }

        throw new ApiException(
            'IDEMPOTENCY_CONFLICT',
            'Idempotency key sudah digunakan untuk pengajuan izin lain.',
            409,
        );
    }
}
