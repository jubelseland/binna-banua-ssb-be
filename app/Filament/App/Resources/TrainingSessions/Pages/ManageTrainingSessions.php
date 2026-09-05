<?php

namespace App\Filament\App\Resources\TrainingSessions\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\TrainingSessions\TrainingSessionResource;
use App\Filament\App\Resources\TrainingSessions\Widgets\TrainingSessionCalendarWidget;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\TrainingSessionService;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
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
                ->modalHeading('Tambah Sesi Khusus')
                ->modalSubmitActionLabel('Simpan Sesi')
                ->schema(TrainingSessionResource::createFormComponents())
                ->visible(fn (): bool => TrainingSessionResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);

                    TrainingSessionResource::runSessionAction(
                        fn (): TrainingSession => app(TrainingSessionService::class)->create($user, $data),
                        'Sesi khusus berhasil dibuat',
                    );
                })
                ->after(function (): void {
                    $this->dispatch('calendar--refresh');
                }),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [TrainingSessionCalendarWidget::class];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
    }
}
