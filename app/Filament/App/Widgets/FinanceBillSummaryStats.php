<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\FinanceBills\Pages\ManageFinanceBills;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageTable;

class FinanceBillSummaryStats extends ModuleSummaryStats
{
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return ManageFinanceBills::class;
    }

    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $query = $this->getPageTableQuery()
            ->where('finance_bills.tenant_id', $tenantId);
        $withoutPaymentAttempt = (clone $query)->whereDoesntHave('paymentAttempts');
        $overdueWithoutPaymentAttempt = (clone $withoutPaymentAttempt)->where('status', 'overdue');
        $withoutPaymentAttemptCount = $withoutPaymentAttempt->count();
        $withoutPaymentAttemptAmount = (clone $withoutPaymentAttempt)->sum('amount_due');
        $overdueWithoutPaymentAttemptCount = $overdueWithoutPaymentAttempt->count();
        $overdueWithoutPaymentAttemptAmount = (clone $overdueWithoutPaymentAttempt)->sum('amount_due');

        return [
            $this->stat('Total tagihan', $this->countValue((clone $query)->count()), 'Seluruh data tagihan', Heroicon::OutlinedRectangleStack, 'primary'),
            $this->stat(
                'Belum masuk verifikasi',
                $this->countValue($withoutPaymentAttemptCount),
                'Belum ada pengajuan pembayaran',
                Heroicon::OutlinedClock,
                $withoutPaymentAttemptCount > 0 ? 'warning' : 'success',
            ),
            $this->stat(
                'Nominal belum diverifikasi',
                $this->moneyValue($withoutPaymentAttemptAmount),
                'Nilai tagihan tanpa payment attempt',
                Heroicon::OutlinedBanknotes,
                $withoutPaymentAttemptCount > 0 ? 'warning' : 'success',
            ),
            $this->stat(
                'Jatuh tempo belum dibayar',
                $this->countValue($overdueWithoutPaymentAttemptCount),
                $this->moneyValue($overdueWithoutPaymentAttemptAmount) . ' perlu ditindaklanjuti',
                Heroicon::OutlinedExclamationTriangle,
                $overdueWithoutPaymentAttemptCount > 0 ? 'danger' : 'success',
            ),
        ];
    }

    private function moneyValue(mixed $value): string
    {
        return 'Rp' . number_format((float) $value, 0, ',', '.');
    }
}
