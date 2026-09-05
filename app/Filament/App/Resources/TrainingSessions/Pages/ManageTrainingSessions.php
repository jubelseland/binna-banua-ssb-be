<?php

namespace App\Filament\App\Resources\TrainingSessions\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\TrainingSessions\TrainingSessionResource;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\TrainingSessionService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ManageTrainingSessions extends ManageTenantRecords
{
    protected static string $resource = TrainingSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createSession')
                ->label('Tambah Sesi Khusus')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->schema(TrainingSessionResource::createFormComponents())
                ->visible(fn (): bool => TrainingSessionResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);

                    TrainingSessionResource::runSessionAction(
                        fn (): TrainingSession => app(TrainingSessionService::class)->create($user, $data),
                        'Sesi khusus berhasil dibuat',
                    );
                }),
        ];
    }
}
