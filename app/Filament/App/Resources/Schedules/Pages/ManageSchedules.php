<?php

namespace App\Filament\App\Resources\Schedules\Pages;

use App\Filament\App\Pages\BulkSchedules;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Schedules\ScheduleResource;
use Filament\Actions\Action;
use Illuminate\Contracts\Support\Htmlable;

class ManageSchedules extends ManageTenantRecords
{
    protected static string $resource = ScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bulkSchedule')
                ->label('Tambah Jadwal Massal')
                ->url(BulkSchedules::getUrl())
                ->visible(fn (): bool => ScheduleResource::canCreate()),
        ];
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Periode akademik aktif: ' . ScheduleResource::activePeriodLabel();
    }
}
