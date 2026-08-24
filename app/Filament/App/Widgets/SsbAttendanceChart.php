<?php

namespace App\Filament\App\Widgets;

use Filament\Widgets\ChartWidget;

class SsbAttendanceChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Tren Kehadiran Siswa';

    protected ?string $description = 'Persentase kehadiran pada 7 sesi latihan terakhir';

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Kehadiran (%)',
                    'data' => [86, 90, 88, 93, 91, 95, 92],
                    'fill' => 'start',
                    'borderColor' => '#2563eb',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.12)',
                    'tension' => 0.35,
                ],
            ],
            'labels' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
