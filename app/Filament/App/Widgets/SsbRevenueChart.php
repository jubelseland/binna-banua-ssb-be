<?php

namespace App\Filament\App\Widgets;

use Filament\Widgets\ChartWidget;

class SsbRevenueChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Pemasukan SPP';

    protected ?string $description = 'Perbandingan pembayaran SPP selama 6 bulan terakhir';

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan SPP',
                    'data' => [14.8, 15.6, 16.2, 17.1, 17.8, 18.4],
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
            'labels' => ['Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
