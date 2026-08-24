<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\ApiException;
use App\Models\User;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\StudentRepositoryInterface;
use BackedEnum;
use DateTimeInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceReportService
{
    public function __construct(
        private AttendanceRepositoryInterface $attendances,
        private ScheduleRepositoryInterface $schedules,
        private StudentRepositoryInterface $students,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(User $user, array $filters): StreamedResponse
    {
        $this->ensureTenant($user);
        $this->ensureRole($user, UserRole::Admin, UserRole::Pelatih, UserRole::OrangTua);

        if (isset($filters['schedule_id']) && $this->schedules->findAccessibleById($user, $filters['schedule_id']) === null) {
            throw new ApiException(
                errorCode: 'RESOURCE_NOT_FOUND',
                message: 'Jadwal latihan tidak ditemukan',
                status: 404,
            );
        }

        if ($user->role === UserRole::OrangTua && ! isset($filters['student_id'])) {
            throw new ApiException(
                errorCode: 'VALIDATION_ERROR',
                message: 'Orang tua wajib memilih siswa saat export absensi',
                status: 422,
            );
        }

        if (isset($filters['student_id']) && $this->students->findAccessibleById($user, $filters['student_id']) === null) {
            throw new ApiException(
                errorCode: 'RESOURCE_NOT_FOUND',
                message: 'Data siswa tidak ditemukan',
                status: 404,
            );
        }

        if ($user->role === UserRole::Pelatih) {
            $coach = $this->schedules->findCoachForUser($user);
            $filters['coach_id'] = $coach?->getKey() ?? '00000000-0000-0000-0000-000000000000';
        }

        $filename = 'rekap-absensi-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($user, $filters): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Tanggal sesi',
                'Jam mulai',
                'Jam selesai',
                'Kelompok',
                'Kategori usia',
                'Lokasi',
                'Nama siswa',
                'Status',
                'Catatan',
                'Dicatat oleh',
                'Waktu dicatat',
            ], ';', '"', '');

            foreach ($this->attendances->lazyForExport($user, $filters) as $attendance) {
                fputcsv($handle, [
                    $this->formatDate($attendance->schedule?->session_date),
                    $this->formatTime($attendance->schedule?->start_time),
                    $this->formatTime($attendance->schedule?->end_time),
                    $attendance->schedule?->batch?->name,
                    $this->formatScalar($attendance->schedule?->batch?->age_category),
                    $attendance->schedule?->location,
                    $attendance->student?->name,
                    $attendance->status,
                    $attendance->note,
                    $attendance->recorder?->name,
                    $this->formatTimestamp($attendance->recorded_at),
                ], ';', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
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
                message: 'Anda tidak memiliki akses ke export absensi',
                status: 403,
            );
        }
    }

    private function formatDate(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : ($value === null ? null : (string) $value);
    }

    private function formatTime(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface ? $value->format('H:i:s') : ($value === null ? null : (string) $value);
    }

    private function formatTimestamp(mixed $value): ?string
    {
        return $value instanceof DateTimeInterface ? $value->format(DateTimeInterface::ATOM) : ($value === null ? null : (string) $value);
    }

    private function formatScalar(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return $value === null ? null : (string) $value;
    }
}
