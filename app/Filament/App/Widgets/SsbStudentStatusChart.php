<?php

namespace App\Filament\App\Widgets;

use App\Models\Student;
use Filament\Widgets\ChartWidget;

class SsbStudentStatusChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Status Siswa';

    protected ?string $description = 'Komposisi siswa berdasarkan status pendaftaran';

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $studentCounts = Student::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->select('status')
            ->selectRaw('count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $statusLabels = [
            'active' => 'Aktif',
            'inactive' => 'Tidak Aktif',
            'alumni' => 'Alumni',
        ];
        $labels = [];
        $data = [];

        foreach ($statusLabels as $status => $label) {
            if (! $studentCounts->has($status)) {
                continue;
            }

            $labels[] = $label;
            $data[] = (int) $studentCounts->get($status);
        }

        foreach ($studentCounts as $status => $count) {
            if (array_key_exists($status, $statusLabels)) {
                continue;
            }

            $labels[] = str_replace('_', ' ', ucfirst($status));
            $data[] = (int) $count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Siswa',
                    'data' => $data,
                    'backgroundColor' => ['#22c55e', '#f59e0b', '#94a3b8'],
                    'borderColor' => '#ffffff',
                    'borderWidth' => 3,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
