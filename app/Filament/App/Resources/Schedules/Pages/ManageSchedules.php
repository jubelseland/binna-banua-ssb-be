<?php

namespace App\Filament\App\Resources\Schedules\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Schedules\ScheduleResource;
use App\Filament\App\Pages\BulkSchedules;
use App\Models\User;
use App\Services\ScheduleTemplateService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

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
            Action::make('createSchedule')
                ->label('Tambah Jadwal')
                ->schema(ScheduleResource::scheduleFormComponents())
                ->visible(fn (): bool => ScheduleResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    app(ScheduleTemplateService::class)->create($user, $data);
                    Notification::make()->success()->title('Jadwal berhasil dibuat')->send();
                }),
        ];
    }
}
