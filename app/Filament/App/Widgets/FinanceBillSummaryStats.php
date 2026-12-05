<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\FinanceBills\FinanceBillResource;
use App\Filament\App\Resources\FinanceBills\Pages\ManageFinanceBills;
use App\Models\FinancePayment;
use App\Models\FinancePaymentAttempt;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FinanceBillSummaryStats extends ModuleSummaryStats
{
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return ManageFinanceBills::class;
    }

    protected function periodFilterEnabled(): bool
    {
        return false;
    }

    /** @return array{period: string, from: ?string, until: ?string, from_table: bool} */
    private function effectivePeriodState(): array
    {
        $issuedFrom = data_get($this->tableFilters, 'issued_date_range.date_from');
        $issuedUntil = data_get($this->tableFilters, 'issued_date_range.date_until');
        $tablePeriod = data_get($this->tableFilters, 'summary_period.value');

        if (filled($issuedFrom) || filled($issuedUntil)) {
            return [
                'period' => 'custom',
                'from' => is_string($issuedFrom) ? $issuedFrom : null,
                'until' => is_string($issuedUntil) ? $issuedUntil : null,
                'from_table' => true,
            ];
        }

        if (filled($tablePeriod)) {
            return [
                'period' => (string) $tablePeriod,
                'from' => null,
                'until' => null,
                'from_table' => true,
            ];
        }

        return [
            'period' => $this->summaryPeriod,
            'from' => $this->summaryDateFrom,
            'until' => $this->summaryDateUntil,
            'from_table' => false,
        ];
    }

    /** @return array{from: ?string, until: ?string} */
    protected function summaryPeriodRange(): array
    {
        $state = $this->effectivePeriodState();

        return FinanceBillResource::periodDateRange($state['period'], $state['from'], $state['until']);
    }

    protected function activePeriodLabel(): string
    {
        $state = $this->effectivePeriodState();

        return FinanceBillResource::activePeriodLabel($state['period'], $state['from'], $state['until']);
    }

    private function hasBillAttributeFilters(): bool
    {
        if (! is_array($this->tableFilters)) {
            return false;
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

    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $state = $this->effectivePeriodState();
        $query = $this->getPageTableQuery()
            ->reorder()
            ->where('finance_bills.tenant_id', $tenantId);

        if (! $state['from_table']) {
            $query = $this->applySummaryPeriod($query, 'finance_bills.issued_at');
        }

        $activeBillsQuery = (clone $query)->where('finance_bills.status', '!=', 'cancelled');
        $unpaidBillsQuery = (clone $query)->whereIn('finance_bills.status', ['issued', 'partially_paid', 'overdue']);
        $withoutPendingAttemptQuery = (clone $unpaidBillsQuery)
            ->whereDoesntHave('paymentAttempts', fn (Builder $attemptQuery): Builder => $attemptQuery->where('status', 'pending'));
        $overdueBillsQuery = (clone $unpaidBillsQuery)
            ->where(function (Builder $query): void {
                $query
                    ->where('finance_bills.status', 'overdue')
                    ->orWhereDate('finance_bills.due_date', '<', today());
            });
        $withoutPendingAttemptCount = $withoutPendingAttemptQuery->count();
        $withoutPendingAttemptAmount = $this->outstandingAmount($withoutPendingAttemptQuery);
        $overdueBillCount = $overdueBillsQuery->count();
        $overdueOutstandingAmount = $this->outstandingAmount($overdueBillsQuery);
        $settledBillCount = (clone $activeBillsQuery)->whereIn('finance_bills.status', ['paid', 'scholarship_covered'])->count();
        $unpaidBillCount = (clone $unpaidBillsQuery)->count();
        $includeIssuedDatesInSubqueries = filled(data_get($this->tableFilters, 'issued_date_range.date_from'))
            || filled(data_get($this->tableFilters, 'issued_date_range.date_until'));
        $hasBillFilters = $this->hasBillAttributeFilters();
        $pendingAttemptsQuery = FinancePaymentAttempt::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'pending')
            ->whereHas('financeBill', function (Builder $billQuery) use ($hasBillFilters, $includeIssuedDatesInSubqueries): void {
                $billQuery->whereIn('status', ['issued', 'partially_paid', 'overdue']);

                if ($hasBillFilters) {
                    FinanceBillResource::applyTableFiltersToQuery(
                        $billQuery,
                        $this->tableFilters ?? [],
                        includePeriod: $includeIssuedDatesInSubqueries,
                    );
                }
            });
        $range = $this->summaryPeriodRange();
        $pendingAttemptsQuery
            ->when($range['from'] !== null, fn (Builder $attemptQuery): Builder => $attemptQuery->whereDate('created_at', '>=', $range['from']))
            ->when($range['until'] !== null, fn (Builder $attemptQuery): Builder => $attemptQuery->whereDate('created_at', '<=', $range['until']));
        $pendingAttemptCount = (clone $pendingAttemptsQuery)->count();
        $pendingAttemptAmount = (clone $pendingAttemptsQuery)->sum('amount');
        $issuedAmount = (clone $activeBillsQuery)->sum('finance_bills.amount_due');
        $outstandingActiveAmount = $this->outstandingAmount($unpaidBillsQuery);
        $paymentsQuery = FinancePayment::query()
            ->where('tenant_id', $tenantId)
            ->when($hasBillFilters, fn (Builder $paymentQuery): Builder => $paymentQuery->whereHas(
                'financeBill',
                fn (Builder $billQuery): Builder => FinanceBillResource::applyTableFiltersToQuery(
                    $billQuery,
                    $this->tableFilters ?? [],
                    includePeriod: $includeIssuedDatesInSubqueries,
                ),
            ));
        $paymentsQuery
            ->when($range['from'] !== null, fn (Builder $paymentQuery): Builder => $paymentQuery->whereDate('settled_at', '>=', $range['from']))
            ->when($range['until'] !== null, fn (Builder $paymentQuery): Builder => $paymentQuery->whereDate('settled_at', '<=', $range['until']));
        $receivedAmount = (clone $paymentsQuery)->whereNotNull('settled_at')->sum('amount_paid');

        return [
            $this->stat(
                'Total tagihan aktif',
                $this->countValue($activeBillsQuery->count()),
                $this->countValue($unpaidBillCount) . ' belum lunas · ' . $this->countValue($settledBillCount) . ' selesai',
                Heroicon::OutlinedRectangleStack,
                'primary',
            ),
            $this->stat(
                'Belum ada pengajuan aktif',
                $this->countValue($withoutPendingAttemptCount),
                $this->moneyValue($withoutPendingAttemptAmount) . ' sisa belum dibayar',
                Heroicon::OutlinedClock,
                $withoutPendingAttemptCount > 0 ? 'warning' : 'success',
            ),
            $this->stat(
                'Menunggu verifikasi',
                $this->countValue($pendingAttemptCount),
                $this->moneyValue($pendingAttemptAmount) . ' perlu ditinjau',
                Heroicon::OutlinedReceiptPercent,
                $pendingAttemptCount > 0 ? 'warning' : 'success',
            ),
            $this->stat(
                'Jatuh tempo',
                $this->countValue($overdueBillCount),
                $this->moneyValue($overdueOutstandingAmount) . ' sisa terlambat',
                Heroicon::OutlinedExclamationTriangle,
                $overdueBillCount > 0 ? 'danger' : 'success',
            ),
            $this->stat(
                'Nilai tagihan diterbitkan',
                $this->moneyValue($issuedAmount),
                'Nominal tagihan aktif pada periode ini',
                Heroicon::OutlinedBanknotes,
                'primary',
            ),
            $this->stat(
                'Pembayaran diterima',
                $this->moneyValue($receivedAmount),
                'Dana yang diselesaikan pada periode ini',
                Heroicon::OutlinedCheckCircle,
                'success',
            ),
            $this->stat(
                'Sisa tagihan aktif',
                $this->moneyValue($outstandingActiveAmount),
                'Belum dibayar dari tagihan aktif',
                Heroicon::OutlinedClock,
                $outstandingActiveAmount > 0 ? 'warning' : 'success',
            ),
            $this->stat(
                'Nominal menunggu verifikasi',
                $this->moneyValue($pendingAttemptAmount),
                $this->countValue($pendingAttemptCount) . ' pengajuan perlu ditinjau',
                Heroicon::OutlinedReceiptPercent,
                $pendingAttemptCount > 0 ? 'warning' : 'success',
            ),
        ];
    }

    private function outstandingAmount(Builder $query): float
    {
        $paidAmountSubquery = '(SELECT SUM(finance_payments.amount_paid) FROM finance_payments WHERE finance_payments.finance_bill_id = finance_bills.id AND finance_payments.tenant_id = finance_bills.tenant_id)';
        $outstandingAmountExpression = "CASE WHEN finance_bills.amount_due > COALESCE({$paidAmountSubquery}, 0) THEN finance_bills.amount_due - COALESCE({$paidAmountSubquery}, 0) ELSE 0 END";

        return (float) (clone $query)->sum(DB::raw($outstandingAmountExpression));
    }

    private function moneyValue(mixed $value): string
    {
        return 'Rp' . number_format((float) $value, 0, ',', '.');
    }
}
