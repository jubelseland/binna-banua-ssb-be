<?php

namespace App\Filament\App\Widgets;

use App\Models\StudentLeaveRequest;
use Filament\Support\Icons\Heroicon;

class StudentLeaveSummaryStats extends ModuleSummaryStats
{
    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $query = StudentLeaveRequest::query()->where('tenant_id', $tenantId);
        $pending = (clone $query)->whereIn('status', ['submitted', 'coach_approved'])->count();
        $approved = (clone $query)->whereIn('status', ['approved', 'auto_approved'])->count();
        $today = today();

        return [
            $this->stat('Total pengajuan', $this->countValue((clone $query)->count()), 'Seluruh periode', Heroicon::OutlinedDocumentText, 'primary'),
            $this->stat('Menunggu proses', $this->countValue($pending), 'Persetujuan coach atau admin', Heroicon::OutlinedClock, $pending > 0 ? 'warning' : 'success'),
            $this->stat('Disetujui', $this->countValue($approved), 'Pengajuan diterima', Heroicon::OutlinedCheckCircle, 'success'),
            $this->stat('Izin aktif hari ini', $this->countValue((clone $query)->whereIn('status', ['approved', 'auto_approved'])->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->count()), 'Sedang berlangsung', Heroicon::OutlinedCalendarDays, 'info'),
        ];
    }
}
