<?php

namespace App\Filament\App\Widgets;

use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\TournamentResult;
use App\Models\Violation;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class SsbOperationsSnapshot extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.app.widgets.ssb-operations-snapshot';

    protected function getViewData(): array
    {
        $tenantId = auth()->user()?->tenant_id;
        $today = today();
        $schedules = Schedule::query()
            ->with(['batch:id,name', 'coach:id,name'])
            ->whereDate('session_date', $today)
            ->whereHas('batch', fn (Builder $query): Builder => $query->where('tenant_id', $tenantId))
            ->orderBy('start_time')
            ->get();
        $latestAttendance = Attendance::query()
            ->with('schedule:id,session_date')
            ->whereHas('schedule.batch', fn (Builder $query): Builder => $query->where('tenant_id', $tenantId))
            ->latest('recorded_at')
            ->first();
        $attendanceRate = null;

        if ($latestAttendance?->schedule?->session_date !== null) {
            $latestSessionDate = $latestAttendance->schedule->session_date;
            $sessionAttendances = Attendance::query()
                ->whereHas('schedule.batch', fn (Builder $query): Builder => $query->where('tenant_id', $tenantId))
                ->whereHas('schedule', fn (Builder $query): Builder => $query->whereDate('session_date', $latestSessionDate))
                ->get(['status']);
            $totalAttendances = $sessionAttendances->count();
            $attendanceRate = $totalAttendances > 0
                ? round(($sessionAttendances->where('status', 'hadir')->count() / $totalAttendances) * 100, 1)
                : null;
        }

        $openViolations = Violation::query()
            ->where('tenant_id', $tenantId)
            ->where('status', '!=', 'selesai')
            ->count();

        return [
            'schedule' => $schedules->map(fn (Schedule $schedule): array => [
                'time' => sprintf(
                    '%s-%s',
                    Carbon::parse($schedule->start_time)->format('H:i'),
                    Carbon::parse($schedule->end_time)->format('H:i'),
                ),
                'group' => data_get($schedule, 'batch.name') ?: 'Kelompok tidak ditemukan',
                'coach' => data_get($schedule, 'coach.name') ?: 'Belum ditentukan',
                'field' => $schedule->location ?: 'Belum ditentukan',
            ])->all(),
            'scheduleDate' => $today->format('d M Y'),
            'metrics' => [
                [
                    'label' => 'Jadwal latihan hari ini',
                    'value' => number_format($schedules->count(), 0, ',', '.'),
                    'description' => $schedules->isNotEmpty() ? 'Sesi latihan terjadwal' : 'Belum ada sesi latihan',
                    'color' => 'success',
                ],
                [
                    'label' => 'Kehadiran terakhir',
                    'value' => $attendanceRate === null ? '-' : sprintf('%s%%', number_format($attendanceRate, 1, ',', '.')),
                    'description' => $latestAttendance?->schedule?->session_date === null
                        ? 'Belum ada absensi tercatat'
                        : sprintf('Sesi %s', Carbon::parse($latestAttendance->schedule->session_date)->format('d M Y')),
                    'color' => $attendanceRate === null || $attendanceRate < 75 ? 'warning' : 'success',
                ],
                [
                    'label' => 'Perlu ditindaklanjuti',
                    'value' => number_format($openViolations, 0, ',', '.'),
                    'description' => 'Pelanggaran belum selesai',
                    'color' => $openViolations > 0 ? 'warning' : 'success',
                ],
            ],
            'activities' => $this->getRecentActivities($tenantId),
        ];
    }

    /**
     * @return array<int, array{title: string, detail: string, time: string, color: string}>
     */
    private function getRecentActivities(?string $tenantId): array
    {
        /** @var array<int, array{title: string, detail: string, color: string, occurred_at: Carbon}> $activities */
        $activities = [];
        $student = Student::query()
            ->where('tenant_id', $tenantId)
            ->with('batch:id,name')
            ->latest('created_at')
            ->first();

        if ($student?->created_at !== null) {
            $activities[] = [
                'title' => 'Siswa baru terdaftar',
                'detail' => sprintf('%s - %s', $student->name, data_get($student, 'batch.name') ?: 'Tanpa kelompok'),
                'color' => 'success',
                'occurred_at' => Carbon::parse($student->created_at),
            ];
        }

        $attendance = Attendance::query()
            ->with(['student:id,name', 'schedule:id,batch_id', 'schedule.batch:id,name'])
            ->whereHas('schedule.batch', fn (Builder $query): Builder => $query->where('tenant_id', $tenantId))
            ->latest('recorded_at')
            ->first();

        if ($attendance?->recorded_at !== null) {
            $status = match ($attendance->status) {
                'hadir' => 'Hadir',
                'izin' => 'Izin',
                'sakit' => 'Sakit',
                'alpa' => 'Alpa',
                default => ucfirst((string) $attendance->status),
            };
            $activities[] = [
                'title' => 'Absensi dicatat',
                'detail' => sprintf('%s - %s (%s)', data_get($attendance, 'student.name') ?: 'Siswa', data_get($attendance, 'schedule.batch.name') ?: 'Kelompok', $status),
                'color' => 'info',
                'occurred_at' => Carbon::parse($attendance->recorded_at),
            ];
        }

        $assessment = SkillAssessment::query()
            ->where('tenant_id', $tenantId)
            ->with('student:id,name')
            ->latest('created_at')
            ->first();

        if ($assessment?->created_at !== null) {
            $activities[] = [
                'title' => 'Penilaian skill diperbarui',
                'detail' => sprintf('%s - %s', data_get($assessment, 'student.name') ?: 'Siswa', ucfirst($assessment->category)),
                'color' => 'primary',
                'occurred_at' => Carbon::parse($assessment->created_at),
            ];
        }

        $violation = Violation::query()
            ->with('student:id,name')
            ->where('tenant_id', $tenantId)
            ->latest('created_at')
            ->first();

        if ($violation?->created_at !== null) {
            $activities[] = [
                'title' => 'Pelanggaran dicatat',
                'detail' => sprintf('%s - %s', data_get($violation, 'student.name') ?: 'Siswa', ucfirst($violation->category)),
                'color' => 'warning',
                'occurred_at' => Carbon::parse($violation->created_at),
            ];
        }

        $tournamentResult = TournamentResult::query()
            ->with(['student:id,name', 'tournament:id,name,tenant_id'])
            ->whereHas('tournament', fn (Builder $query): Builder => $query->where('tenant_id', $tenantId))
            ->latest('created_at')
            ->first();

        if ($tournamentResult?->created_at !== null) {
            $activities[] = [
                'title' => 'Hasil turnamen dicatat',
                'detail' => sprintf('%s - %s', data_get($tournamentResult, 'student.name') ?: 'Siswa', data_get($tournamentResult, 'tournament.name') ?: 'Turnamen'),
                'color' => 'info',
                'occurred_at' => Carbon::parse($tournamentResult->created_at),
            ];
        }

        usort($activities, fn (array $left, array $right): int => $right['occurred_at']->getTimestamp() <=> $left['occurred_at']->getTimestamp());

        return array_map(
            fn (array $activity): array => [
                'title' => $activity['title'],
                'detail' => $activity['detail'],
                'time' => $activity['occurred_at']->diffForHumans(),
                'color' => $activity['color'],
            ],
            array_slice($activities, 0, 4),
        );
    }
}
