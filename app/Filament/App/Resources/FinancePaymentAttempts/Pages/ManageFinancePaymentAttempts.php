<?php

namespace App\Filament\App\Resources\FinancePaymentAttempts\Pages;

use App\Filament\App\Resources\FinancePaymentAttempts\FinancePaymentAttemptResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Widgets\FinancePaymentAttemptSummaryStats;
use Filament\Actions\Action;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Support\Icons\Heroicon;

class ManageFinancePaymentAttempts extends ManageTenantRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = FinancePaymentAttemptResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [FinancePaymentAttemptSummaryStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportFinancePaymentAttempts')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('finance-payment-attempts.export', ['filters' => $this->getExportFilters()]), shouldOpenInNewTab: true)
                ->visible(fn (): bool => FinancePaymentAttemptResource::canViewAny()),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    protected function getExportFilters(): array
    {
        if (blank(data_get($this->tableFilters, 'status.value'))) {
            return [];
        }

        return [
            'status' => [
                'value' => data_get($this->tableFilters, 'status.value'),
            ],
        ];
    }
}
