<?php

namespace App\Filament\App\Resources\Schedules\Pages;

use App\Filament\App\Pages\BulkSchedules;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Schedules\ScheduleResource;
use App\Models\TrainingScheduleTemplate;
use App\Models\User;
use App\Services\ScheduleTemplateService;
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
            Action::make('createSchedule')
                ->label('Tambah Jadwal')
                ->modalDescription('Buat satu jadwal latihan untuk periode akademik aktif.')
                ->modalWidth('4xl')
                ->modalSubmitActionLabel('Simpan Jadwal')
                ->modalCancelActionLabel('Batal')
                ->schema(ScheduleResource::scheduleFormComponents())
                ->visible(fn (): bool => ScheduleResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);

                    ScheduleResource::runScheduleAction(
                        fn (): TrainingScheduleTemplate => app(ScheduleTemplateService::class)->create($user, $data),
                        'Jadwal berhasil dibuat',
                    );
                }),
        ];
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Periode akademik aktif: ' . ScheduleResource::activePeriodLabel();
    }
}
