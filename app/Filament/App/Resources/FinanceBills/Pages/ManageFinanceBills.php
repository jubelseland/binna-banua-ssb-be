<?php

namespace App\Filament\App\Resources\FinanceBills\Pages;

use App\Actions\Finance\CreateFinanceBill;
use App\Filament\App\Resources\FinanceBills\FinanceBillResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Widgets\FinanceBillSummaryStats;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Support\Icons\Heroicon;

class ManageFinanceBills extends ManageTenantRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = FinanceBillResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [FinanceBillSummaryStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportFinanceBills')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('finance-bills.export', ['filters' => $this->getExportFilters()]), shouldOpenInNewTab: true)
                ->visible(fn (): bool => FinanceBillResource::canViewAny()),
            Action::make('createBill')
                ->label('Buat Tagihan')
                ->schema(FinanceBillResource::createFormComponents())
                ->visible(fn (): bool => FinanceBillResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);

                    $recipientType = $data['recipient_type'] ?? CreateFinanceBill::TARGET_INDIVIDUAL;

                    if ($recipientType === CreateFinanceBill::TARGET_INDIVIDUAL) {
                        app(CreateFinanceBill::class)($user, $data);
                        Notification::make()->success()->title('Tagihan diterbitkan')->send();

                        return;
                    }

                    $bills = app(CreateFinanceBill::class)->createMany($user, $data);
                    Notification::make()->success()->title($bills->count() . ' tagihan diterbitkan')->send();
                }),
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
