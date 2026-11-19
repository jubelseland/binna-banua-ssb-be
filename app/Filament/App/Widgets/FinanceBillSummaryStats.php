<?php

namespace App\Filament\App\Widgets;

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
        return true;
    }

    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $query = $this->applySummaryPeriod($this->getPageTableQuery(), 'finance_bills.issued_at')
            ->where('finance_bills.tenant_id', $tenantId);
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
        $pendingAttemptsQuery = FinancePaymentAttempt::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'pending')
            ->whereHas('financeBill', fn (Builder $billQuery): Builder => $billQuery->whereIn('status', ['issued', 'partially_paid', 'overdue']));
        $range = $this->summaryPeriodRange();
        $pendingAttemptsQuery
            ->when($range['from'] !== null, fn (Builder $attemptQuery): Builder => $attemptQuery->whereDate('created_at', '>=', $range['from']))
            ->when($range['until'] !== null, fn (Builder $attemptQuery): Builder => $attemptQuery->whereDate('created_at', '<=', $range['until']));
        $pendingAttemptCount = (clone $pendingAttemptsQuery)->count();
        $pendingAttemptAmount = (clone $pendingAttemptsQuery)->sum('amount');
        $issuedAmount = (clone $activeBillsQuery)->sum('finance_bills.amount_due');
        $outstandingActiveAmount = $this->outstandingAmount($unpaidBillsQuery);
        $paymentsQuery = FinancePayment::query()->where('tenant_id', $tenantId);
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
