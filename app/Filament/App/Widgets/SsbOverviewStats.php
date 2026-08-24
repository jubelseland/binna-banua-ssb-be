<?php

namespace App\Filament\App\Widgets;

use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SsbOverviewStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Siswa', '128')
                ->description('12 siswa baru bulan ini')
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->chart([82, 89, 94, 101, 110, 119, 128])
                ->color('primary'),
            Stat::make('Siswa Aktif', '121')
                ->description('94,5% dari total siswa')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->chart([78, 84, 88, 96, 104, 113, 121])
                ->color('success'),
            Stat::make('Pelatih Aktif', '14')
                ->description('8 kelompok latihan aktif')
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->chart([8, 9, 10, 11, 12, 13, 14])
                ->color('info'),
            Stat::make('Tagihan Bulan Ini', 'Rp 18,4 jt')
                ->description('86% sudah terbayar')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->chart([12, 14, 15, 16, 17, 17.8, 18.4])
                ->color('warning'),
        ];
    }
}
