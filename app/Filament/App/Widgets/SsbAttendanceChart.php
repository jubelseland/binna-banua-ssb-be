<?php

namespace App\Filament\App\Widgets;

use App\Models\Schedule;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class SsbAttendanceChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Tren Kehadiran Siswa';

    protected ?string $description = 'Persentase kehadiran pada 7 sesi latihan terakhir';

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $schedules = Schedule::query()
            ->with('batch:id,name')
            ->whereHas('batch', fn (Builder $query): Builder => $query
                ->where('tenant_id', auth()->user()?->tenant_id))
            ->whereHas('attendances')
            ->withCount([
                'attendances',
                'attendances as present_attendances_count' => fn (Builder $query): Builder => $query
                    ->where('status', 'hadir'),
            ])
            ->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->limit(7)
            ->get()
            ->reverse();

        $labels = [];
        $attendancePercentages = [];

        foreach ($schedules as $schedule) {
            $totalAttendances = (int) $schedule->attendances_count;
            $presentAttendances = (int) $schedule->getAttribute('present_attendances_count');

            $labels[] = sprintf(
                '%s - %s',
                Carbon::parse($schedule->session_date)->format('d M'),
                data_get($schedule, 'batch.name') ?: 'Kelompok',
            );
            $attendancePercentages[] = $totalAttendances > 0
                ? round(($presentAttendances / $totalAttendances) * 100, 1)
                : 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Kehadiran (%)',
                    'data' => $attendancePercentages,
                    'fill' => 'start',
                    'borderColor' => '#2563eb',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.12)',
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
