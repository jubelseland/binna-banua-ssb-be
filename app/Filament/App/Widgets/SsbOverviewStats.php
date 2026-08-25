<?php

namespace App\Filament\App\Widgets;

use App\Models\Batch;
use App\Models\Coach;
use App\Models\Schedule;
use App\Models\Student;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class SsbOverviewStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $tenantId = auth()->user()?->tenant_id;
        $totalStudents = Student::query()->where('tenant_id', $tenantId)->count();
        $activeStudents = Student::query()->where('tenant_id', $tenantId)->where('status', 'active')->count();
        $newStudentsThisMonth = Student::query()
            ->where('tenant_id', $tenantId)
            ->whereBetween('join_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
        $activeCoaches = Coach::query()
            ->where('tenant_id', $tenantId)
            ->whereHas('user', fn (Builder $query): Builder => $query->where('is_active', true))
            ->count();
        $batchCount = Batch::query()->where('tenant_id', $tenantId)->count();
        $todayScheduleCount = Schedule::query()
            ->whereDate('session_date', today())
            ->whereHas('batch', fn (Builder $query): Builder => $query->where('tenant_id', $tenantId))
            ->count();
        $activePercentage = $totalStudents > 0
            ? round(($activeStudents / $totalStudents) * 100, 1)
            : 0;

        return [
            Stat::make('Total Siswa', number_format($totalStudents, 0, ',', '.'))
                ->description(sprintf('%s siswa baru bulan ini', number_format($newStudentsThisMonth, 0, ',', '.')))
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->chart($this->getStudentTrend())
                ->color('primary'),
            Stat::make('Siswa Aktif', number_format($activeStudents, 0, ',', '.'))
                ->description(sprintf('%s%% dari total siswa', number_format($activePercentage, 1, ',', '.')))
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->chart($this->getStudentTrend(activeOnly: true))
                ->color('success'),
            Stat::make('Pelatih Aktif', number_format($activeCoaches, 0, ',', '.'))
                ->description(sprintf('%s kelompok latihan', number_format($batchCount, 0, ',', '.')))
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->color('info'),
            Stat::make('Jadwal Hari Ini', number_format($todayScheduleCount, 0, ',', '.'))
                ->description($todayScheduleCount > 0 ? 'Sesi latihan terjadwal' : 'Belum ada sesi latihan')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('warning'),
        ];
    }

    /** @return array<int, int> */
    private function getStudentTrend(bool $activeOnly = false): array
    {
        return collect(range(6, 0))
            ->map(function (int $monthsAgo) use ($activeOnly): int {
                $monthEnd = now()->subMonths($monthsAgo)->endOfMonth();

                return Student::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->whereDate('join_date', '<=', $monthEnd)
                    ->when($activeOnly, fn (Builder $query): Builder => $query->where('status', 'active'))
                    ->count();
            })
            ->all();
    }
}
