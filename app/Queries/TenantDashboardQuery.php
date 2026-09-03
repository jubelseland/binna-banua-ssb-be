<?php

namespace App\Queries;

use App\Models\Announcement;
use App\Models\EmployeeLeaveRequest;
use App\Models\FinanceBill;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\StudentLeaveRequest;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Carbon;

final class TenantDashboardQuery
{
    /**
     * @return array{metrics: list<array{label: string, value: string, description: string, color: string}>, schedule: list<array{time: string, group: string, coach: string, field: string}>, scheduleDate: string, activities: list<array{title: string, detail: string, time: string, color: string}>}
     */
    public function for(User $user): array
    {
        $tenantId = $user->tenant_id;

        if ($tenantId === null) {
            return $this->emptyState();
        }

        $today = today();
        $sessions = TrainingSession::query()
            ->where('tenant_id', $tenantId)
            ->whereDate('session_date', $today)
            ->where('status', '!=', TrainingSession::STATUS_CANCELLED)
            ->with(['squad', 'tournamentTeam', 'coachProfile.employee'])
            ->orderBy('start_time')
            ->get();

        $latestAttendance = StudentAttendanceEntry::query()
            ->where('tenant_id', $tenantId)
            ->whereNotNull('checked_at')
            ->latest('checked_at')
            ->first();

        [$attendanceValue, $attendanceDescription, $attendanceColor] = $this->attendanceMetric($latestAttendance);
        $followUpCount = Student::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('registration_status', ['submitted', 'under_review', 'waitlisted'])
            ->count()
            + StudentLeaveRequest::query()
                ->where('tenant_id', $tenantId)
                ->whereIn('status', ['submitted', 'coach_approved'])
                ->count()
            + EmployeeLeaveRequest::query()
                ->where('tenant_id', $tenantId)
                ->where('status', 'submitted')
                ->count();

        return [
            'metrics' => [
                [
                    'label' => 'Jadwal latihan hari ini',
                    'value' => number_format($sessions->count(), 0, ',', '.'),
                    'description' => $sessions->isEmpty() ? 'Belum ada sesi latihan' : 'Sesi latihan terjadwal',
                    'color' => $sessions->isEmpty() ? 'info' : 'success',
                ],
                [
                    'label' => 'Kehadiran terakhir',
                    'value' => $attendanceValue,
                    'description' => $attendanceDescription,
                    'color' => $attendanceColor,
                ],
                [
                    'label' => 'Perlu ditindaklanjuti',
                    'value' => number_format($followUpCount, 0, ',', '.'),
                    'description' => $followUpCount === 0 ? 'Tidak ada antrean tindakan' : 'Antrean registration, izin, atau approval',
                    'color' => $followUpCount === 0 ? 'success' : 'warning',
                ],
            ],
            'schedule' => $sessions->map(fn (TrainingSession $session): array => [
                'time' => $this->formatTimeRange($session),
                'group' => $session->squad?->name ?? $session->tournamentTeam?->name ?? 'Tim turnamen',
                'coach' => $session->coachProfile?->employee?->full_name ?? 'Belum ditentukan',
                'field' => $session->location ?: 'Belum ditentukan',
            ])->values()->all(),
            'scheduleDate' => $today->translatedFormat('d M Y'),
            'activities' => $this->recentActivities($tenantId),
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function attendanceMetric(?StudentAttendanceEntry $latestAttendance): array
    {
        if ($latestAttendance === null) {
            return ['—', 'Belum ada absensi tercatat', 'info'];
        }

        $entries = StudentAttendanceEntry::query()
            ->where('training_session_id', $latestAttendance->training_session_id)
            ->get(['status']);
        $total = $entries->count();
        $present = $entries->whereIn('status', ['hadir', 'terlambat'])->count();
        $rate = $total > 0 ? round(($present / $total) * 100, 1) : 0;

        return [
            sprintf('%s%%', number_format($rate, 1, ',', '.')),
            sprintf('Sesi terakhir · %s', $latestAttendance->checked_at?->translatedFormat('d M Y') ?? 'tanggal tidak tersedia'),
            $rate >= 75 ? 'success' : 'warning',
        ];
    }

    private function formatTimeRange(TrainingSession $session): string
    {
        return sprintf(
            '%s-%s',
            Carbon::parse($session->start_time)->format('H:i'),
            Carbon::parse($session->end_time)->format('H:i'),
        );
    }

    /**
     * @return list<array{title: string, detail: string, time: string, color: string}>
     */
    private function recentActivities(string $tenantId): array
    {
        $activities = collect();

        $student = Student::query()
            ->where('tenant_id', $tenantId)
            ->latest('created_at')
            ->first();

        if ($student?->created_at !== null) {
            $activities->push([
                'title' => 'Siswa baru terdaftar',
                'detail' => sprintf('%s · %s', $student->name, str_replace('_', ' ', (string) $student->registration_status)),
                'color' => 'success',
                'occurred_at' => $student->created_at,
            ]);
        }

        $leave = StudentLeaveRequest::query()
            ->where('tenant_id', $tenantId)
            ->with('student')
            ->latest('created_at')
            ->first();

        if ($leave?->created_at !== null) {
            $activities->push([
                'title' => 'Pengajuan izin siswa',
                'detail' => sprintf('%s · %s', $leave->student?->name ?? 'Siswa', str_replace('_', ' ', $leave->status)),
                'color' => 'warning',
                'occurred_at' => $leave->created_at,
            ]);
        }

        $bill = FinanceBill::query()
            ->where('tenant_id', $tenantId)
            ->with('student')
            ->latest('created_at')
            ->first();

        if ($bill?->created_at !== null) {
            $activities->push([
                'title' => 'Tagihan siswa dibuat',
                'detail' => sprintf('%s · %s', $bill->student?->name ?? 'Siswa', $bill->title),
                'color' => 'info',
                'occurred_at' => $bill->created_at,
            ]);
        }

        $announcement = Announcement::query()
            ->where('tenant_id', $tenantId)
            ->latest('created_at')
            ->first();

        if ($announcement?->created_at !== null) {
            $activities->push([
                'title' => 'Pengumuman diperbarui',
                'detail' => $announcement->translated('title'),
                'color' => 'primary',
                'occurred_at' => $announcement->created_at,
            ]);
        }

        return $activities
            ->sortByDesc('occurred_at')
            ->take(4)
            ->map(fn (array $activity): array => [
                'title' => $activity['title'],
                'detail' => $activity['detail'],
                'time' => $activity['occurred_at']->diffForHumans(),
                'color' => $activity['color'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{metrics: list<array{label: string, value: string, description: string, color: string}>, schedule: list<array{time: string, group: string, coach: string, field: string}>, scheduleDate: string, activities: list<array{title: string, detail: string, time: string, color: string}>}
     */
    private function emptyState(): array
    {
        return [
            'metrics' => [
                ['label' => 'Jadwal latihan hari ini', 'value' => '0', 'description' => 'Belum ada sesi latihan', 'color' => 'info'],
                ['label' => 'Kehadiran terakhir', 'value' => '—', 'description' => 'Belum ada absensi tercatat', 'color' => 'info'],
                ['label' => 'Perlu ditindaklanjuti', 'value' => '0', 'description' => 'Tidak ada antrean tindakan', 'color' => 'success'],
            ],
            'schedule' => [],
            'scheduleDate' => today()->translatedFormat('d M Y'),
            'activities' => [],
        ];
    }
}
