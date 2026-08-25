<?php

namespace App\Filament\App\Widgets;

use App\Models\Student;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SsbStudentGrowthChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Pendaftaran Siswa Baru';

    protected ?string $description = 'Jumlah siswa baru selama 6 bulan terakhir';

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $months = collect(range(5, 0))
            ->map(fn (int $monthsAgo) => now()->subMonths($monthsAgo)->startOfMonth());
        $students = Student::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->whereBetween('join_date', [
                $months->first(),
                Carbon::parse($months->last())->endOfMonth(),
            ])
            ->get(['join_date']);

        return [
            'datasets' => [
                [
                    'label' => 'Siswa baru',
                    'data' => $months->map(fn ($month): int => $students
                        ->filter(fn (Student $student): bool => Carbon::parse($student->join_date)->isSameMonth($month))
                        ->count())
                        ->all(),
                    'backgroundColor' => '#0ea5e9',
                    'borderColor' => '#0284c7',
                    'borderWidth' => 1,
                    'borderRadius' => 10,
                    'borderSkipped' => false,
                    'barPercentage' => 0.68,
                    'categoryPercentage' => 0.72,
                    'maxBarThickness' => 48,
                ],
            ],
            'labels' => $months->map(fn ($month): string => $month->format('M Y'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
