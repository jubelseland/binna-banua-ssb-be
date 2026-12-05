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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

class ManageFinanceBills extends ManageTenantRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = FinanceBillResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [FinanceBillSummaryStats::class];
    }

    public function headerWidgets(Schema $schema): Schema
    {
        return $schema
            ->components([
                RenderHook::make(PanelsRenderHook::PAGE_HEADER_WIDGETS_START),
                SchemaView::make('filament.app.resources.finance-bills.partials.top-filters'),
                Grid::make($this->getHeaderWidgetsColumns())
                    ->schema(fn (): array => $this->cachedHeaderWidgetsSchemaComponents ??= $this->getWidgetsSchemaComponents($this->getHeaderWidgets())),
                RenderHook::make(PanelsRenderHook::PAGE_HEADER_WIDGETS_END),
            ])
            ->hidden(fn (): bool => empty($this->cachedHeaderWidgetsSchemaComponents ??= $this->getWidgetsSchemaComponents($this->getHeaderWidgets())));
    }

    public function updatedTableFilters(mixed $value = null, ?string $key = null): void
    {
        if ($key === 'summary_period.value' && filled($value) && $value !== 'custom') {
            data_set($this->tableFilters, 'issued_date_range.date_from', null);
            data_set($this->tableFilters, 'issued_date_range.date_until', null);
        } elseif (is_string($key) && str_starts_with($key, 'issued_date_range.')) {
            $hasExplicitIssuedDates = filled(data_get($this->tableFilters, 'issued_date_range.date_from'))
                || filled(data_get($this->tableFilters, 'issued_date_range.date_until'));

            if ($hasExplicitIssuedDates) {
                data_set($this->tableFilters, 'summary_period.value', 'custom');
            } elseif (data_get($this->tableFilters, 'summary_period.value') === 'custom') {
                data_set($this->tableFilters, 'summary_period.value', 'this_month');
            }
        } elseif ($key === 'age_class_id.value') {
            $selectedSquadId = data_get($this->tableFilters, 'squad_id.value');

            if (filled($selectedSquadId) && ! array_key_exists((string) $selectedSquadId, $this->getSquadFilterOptions())) {
                data_set($this->tableFilters, 'squad_id.value', null);
            }
        }

        $this->flushCachedTableRecords();

        parent::updatedTableFilters();
    }

    protected function handleTableFilterUpdates(): void
    {
        $this->flushCachedTableRecords();

        parent::handleTableFilterUpdates();
    }

    public function resetFinanceBillFilters(): void
    {
        $this->resetTableFiltersForm();
        $this->flushCachedTableRecords();
    }

    /** @return array<string, string> */
    public function getFilterPeriodOptions(): array
    {
        return FinanceBillResource::periodOptions();
    }

    /** @return array<string, string> */
    public function getStatusFilterOptions(): array
    {
        return FinanceBillResource::statusOptions();
    }

    /** @return array<string, string> */
    public function getBillTypeFilterOptions(): array
    {
        return FinanceBillResource::billTypeOptions();
    }

    /** @return array<string, string> */
    public function getAgeClassFilterOptions(): array
    {
        return FinanceBillResource::ageClassOptions();
    }

    /** @return array<string, string> */
    public function getSquadFilterOptions(): array
    {
        $ageClassId = data_get($this->tableFilters, 'age_class_id.value');

        return FinanceBillResource::squadOptions(filled($ageClassId) ? (string) $ageClassId : null);
    }

    public function getActivePeriodLabel(): string
    {
        $issuedFrom = data_get($this->tableFilters, 'issued_date_range.date_from');
        $issuedUntil = data_get($this->tableFilters, 'issued_date_range.date_until');

        if (filled($issuedFrom) || filled($issuedUntil)) {
            return FinanceBillResource::activePeriodLabel(
                'custom',
                is_string($issuedFrom) ? $issuedFrom : null,
                is_string($issuedUntil) ? $issuedUntil : null,
            );
        }

        $period = data_get($this->tableFilters, 'summary_period.value') ?? 'this_month';

        return FinanceBillResource::activePeriodLabel((string) $period);
    }

    public function hasActiveCustomFilters(): bool
    {
        $period = data_get($this->tableFilters, 'summary_period.value');

        if (filled($period) && $period !== 'this_month') {
            return true;
        }

        foreach (['status', 'bill_type_id', 'age_class_id', 'squad_id'] as $filter) {
            if (filled(data_get($this->tableFilters, "{$filter}.value"))) {
                return true;
            }
        }

        foreach (['due_date_range', 'issued_date_range'] as $filter) {
            if (filled(data_get($this->tableFilters, "{$filter}.date_from")) || filled(data_get($this->tableFilters, "{$filter}.date_until"))) {
                return true;
            }
        }

        return false;
    }

    protected function applyFiltersToTableQuery(Builder $query, bool $isResolvingRecord = false): Builder
    {
        $query = parent::applyFiltersToTableQuery($query, $isResolvingRecord);

        $issuedDateRange = data_get($this->tableFilters, 'issued_date_range', []);
        $hasExplicitIssuedDates = filled($issuedDateRange['date_from'] ?? null) || filled($issuedDateRange['date_until'] ?? null);

        if ($hasExplicitIssuedDates) {
            return $query;
        }

        $summaryPeriod = data_get($this->tableFilters, 'summary_period.value');

        if (filled($summaryPeriod) && ! in_array($summaryPeriod, ['all', 'custom'], true)) {
            return FinanceBillResource::applySummaryPeriodFilter($query, (string) $summaryPeriod);
        }

        return $query;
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
        $filters = [];
        $period = data_get($this->tableFilters, 'summary_period.value');
        $issuedFrom = data_get($this->tableFilters, 'issued_date_range.date_from');
        $issuedUntil = data_get($this->tableFilters, 'issued_date_range.date_until');

        if (filled($period) && ($period !== 'custom' || filled($issuedFrom) || filled($issuedUntil))) {
            $filters['summary_period'] = ['value' => $period];
        }

        foreach (['status', 'bill_type_id', 'age_class_id', 'squad_id'] as $filter) {
            $value = data_get($this->tableFilters, "{$filter}.value");

            if (filled($value)) {
                $filters[$filter] = ['value' => $value];
            }
        }

        foreach (['due_date_range', 'issued_date_range'] as $filter) {
            $dateFrom = data_get($this->tableFilters, "{$filter}.date_from");
            $dateUntil = data_get($this->tableFilters, "{$filter}.date_until");

            if (filled($dateFrom) || filled($dateUntil)) {
                $filters[$filter] = [
                    'date_from' => $dateFrom,
                    'date_until' => $dateUntil,
                ];
            }
        }

        return $filters;
    }
}
