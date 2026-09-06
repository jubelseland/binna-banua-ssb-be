<?php

namespace App\Filament\App\Widgets;

use App\Models\EmployeeLeaveRequest;
use Filament\Support\Icons\Heroicon;

class EmployeeLeaveSummaryStats extends ModuleSummaryStats
{
    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $query = EmployeeLeaveRequest::query()->where('tenant_id', $tenantId);
        $today = today();

        return [
            $this->stat('Total pengajuan', $this->countValue((clone $query)->count()), 'Seluruh periode', Heroicon::OutlinedDocumentText, 'primary'),
            $this->stat('Menunggu persetujuan', $this->countValue((clone $query)->where('status', 'submitted')->count()), 'Perlu ditinjau', Heroicon::OutlinedClock, 'warning'),
            $this->stat('Disetujui', $this->countValue((clone $query)->where('status', 'approved')->count()), 'Pengajuan diterima', Heroicon::OutlinedCheckCircle, 'success'),
            $this->stat('Izin aktif hari ini', $this->countValue((clone $query)->where('status', 'approved')->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->count()), 'Sedang berlangsung', Heroicon::OutlinedCalendarDays, 'info'),
        ];
    }
}
