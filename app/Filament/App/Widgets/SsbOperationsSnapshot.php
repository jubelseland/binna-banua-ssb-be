<?php

namespace App\Filament\App\Widgets;

use Filament\Widgets\Widget;

class SsbOperationsSnapshot extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.app.widgets.ssb-operations-snapshot';

    protected function getViewData(): array
    {
        return [
            'schedule' => [
                ['time' => '16.00-17.30', 'group' => 'KU-10 Garuda', 'coach' => 'Coach Arif', 'field' => 'Lapangan A'],
                ['time' => '16.00-17.30', 'group' => 'KU-12 Elang', 'coach' => 'Coach Bima', 'field' => 'Lapangan B'],
                ['time' => '17.30-19.00', 'group' => 'KU-14 Rajawali', 'coach' => 'Coach Deni', 'field' => 'Lapangan A'],
                ['time' => '17.30-19.00', 'group' => 'KU-16 Garuda Muda', 'coach' => 'Coach Fajar', 'field' => 'Lapangan C'],
            ],
            'activities' => [
                ['title' => 'Siswa baru terdaftar', 'detail' => 'Raka Pratama - KU-10', 'time' => '10 menit lalu', 'color' => 'success'],
                ['title' => 'Pembayaran diterima', 'detail' => 'SPP Agustus - 8 transaksi', 'time' => '1 jam lalu', 'color' => 'info'],
                ['title' => 'Penilaian skill diperbarui', 'detail' => 'KU-12 Elang - 16 siswa', 'time' => 'Kemarin', 'color' => 'primary'],
                ['title' => 'Perlu tindak lanjut', 'detail' => '12 tagihan belum dibayar', 'time' => 'Kemarin', 'color' => 'warning'],
            ],
        ];
    }
}
