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
use Illuminate\Contracts\Support\Htmlable;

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
                ->modalDescription('Buat satu sesi latihan untuk tim pada periode akademik aktif.')
                ->modalWidth('4xl')
                ->modalSubmitActionLabel('Simpan Sesi')
                ->modalCancelActionLabel('Batal')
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

    public function getSubheading(): string | Htmlable | null
    {
        return 'Periode akademik aktif: ' . TrainingSessionResource::activePeriodLabel();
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
