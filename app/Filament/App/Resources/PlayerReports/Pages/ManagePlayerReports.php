<?php

namespace App\Filament\App\Resources\PlayerReports\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\PlayerReports\PlayerReportResource;
use App\Models\User;
use App\Services\PlayerReportService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class ManagePlayerReports extends ManageTenantRecords
{
    protected static string $resource = PlayerReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportReports')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('player-reports.export', ['filters' => $this->getExportFilters()]), shouldOpenInNewTab: true)
                ->visible(fn (): bool => PlayerReportResource::canViewAny()),
            Action::make('createReport')
                ->label('Upload Rapor')
                ->schema(PlayerReportResource::formComponents())
                ->visible(fn (): bool => PlayerReportResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    app(PlayerReportService::class)->create($user, $data);
                    Notification::make()->success()->title('Rapor berhasil diunggah')->send();
                }),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    protected function getExportFilters(): array
    {
        $periodId = data_get($this->tableFilters, 'training_period_id.value');

        return filled($periodId)
            ? ['training_period_id' => ['value' => $periodId]]
            : [];
    }
}
