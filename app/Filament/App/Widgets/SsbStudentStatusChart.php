<?php

namespace App\Filament\App\Widgets;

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
        return [
            'datasets' => [
                [
                    'label' => 'Siswa',
                    'data' => [121, 5, 18],
                    'backgroundColor' => ['#22c55e', '#f59e0b', '#94a3b8'],
                    'borderColor' => '#ffffff',
                    'borderWidth' => 3,
                ],
            ],
            'labels' => ['Aktif', 'Tidak Aktif', 'Alumni'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
