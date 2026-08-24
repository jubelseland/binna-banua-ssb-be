<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\User;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AttendanceService
{
    public function __construct(
        private AttendanceRepositoryInterface $attendances,
        private ScheduleRepositoryInterface $schedules,
        private StudentRepositoryInterface $students,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Attendance>
     */
    public function paginateForSchedule(User $user, string $scheduleId, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih);

        $schedule = $this->schedules->findAccessibleById($user, $scheduleId);

        if ($schedule === null) {
            throw $this->scheduleNotFound();
        }

        return $this->attendances->paginateForSchedule(
            $schedule,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-recorded_at'),
        );
    }

    /**
     * @param  list<array{student_id: string, status: string, note?: string|null}>  $records
     * @return Collection<int, Attendance>
     */
    public function recordBulk(User $user, string $scheduleId, array $records): Collection
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Pelatih);

        $schedule = $this->schedules->findAccessibleById($user, $scheduleId);

        if ($schedule === null) {
            throw $this->scheduleNotFound();
        }

        $studentIds = array_values(array_unique(array_column($records, 'student_id')));
        $students = $this->students->findForBatch($user, (string) $schedule->batch_id, $studentIds);

        if ($students->count() !== count($studentIds)) {
            throw new ApiException(
                errorCode: 'RESOURCE_NOT_FOUND',
                message: 'Siswa tidak terdaftar dalam kelompok jadwal ini',
                status: 404,
            );
        }

        return $this->attendances->upsertForSchedule($schedule, $user, $records);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Attendance>
     */
    public function paginateForStudent(User $user, string $studentId, array $filters): LengthAwarePaginator
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih, UserRole::OrangTua, UserRole::Siswa);

        $student = $this->students->findAccessibleById($user, $studentId);

        if ($student === null) {
            throw new ApiException(
                errorCode: 'RESOURCE_NOT_FOUND',
                message: 'Data siswa tidak ditemukan',
                status: 404,
            );
        }

        return $this->attendances->paginateForStudent(
            $user,
            $student,
            $filters,
            (int) ($filters['per_page'] ?? 15),
            (string) ($filters['sort'] ?? '-recorded_at'),
        );
    }

    private function ensureTenant(User $user): void
    {
        if ($user->tenant_id === null) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Akun belum terhubung ke SSB',
                status: 403,
            );
        }
    }

    private function ensureRole(User $user, UserRole ...$roles): void
    {
        if (! in_array($user->role, $roles, true)) {
            throw new ApiException(
                errorCode: 'FORBIDDEN_ROLE',
                message: 'Anda tidak memiliki akses ke modul absensi',
                status: 403,
            );
        }
    }

    private function scheduleNotFound(): ApiException
    {
        return new ApiException(
            errorCode: 'RESOURCE_NOT_FOUND',
            message: 'Jadwal latihan tidak ditemukan',
            status: 404,
        );
    }
}
