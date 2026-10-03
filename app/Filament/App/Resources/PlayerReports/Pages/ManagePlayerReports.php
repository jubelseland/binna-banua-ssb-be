<?php

namespace App\Filament\App\Resources\PlayerReports\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\PlayerReports\PlayerReportResource;
use Filament\Actions\Action;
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
