<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\StudentLeaves\Pages\ManageStudentLeaves;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageTable;

class StudentLeaveSummaryStats extends ModuleSummaryStats
{
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return ManageStudentLeaves::class;
    }

    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $query = $this->getPageTableQuery();
        $pending = (clone $query)->whereIn('status', ['submitted', 'coach_approved'])->count();
        $approved = (clone $query)->whereIn('status', ['approved', 'auto_approved'])->count();
        $today = today();
        $hasDateRange = filled(data_get($this->tableFilters, 'date_range.date_from'))
            || filled(data_get($this->tableFilters, 'date_range.date_until'));
        $activeQuery = (clone $query)->whereIn('status', ['approved', 'auto_approved']);

        if (! $hasDateRange) {
            $activeQuery
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today);
        }
        $periodDescription = $hasDateRange ? 'Sesuai range tanggal' : 'Seluruh periode';

        return [
            $this->stat('Total pengajuan', $this->countValue((clone $query)->count()), $periodDescription, Heroicon::OutlinedDocumentText, 'primary'),
            $this->stat('Menunggu proses', $this->countValue($pending), 'Persetujuan coach atau admin', Heroicon::OutlinedClock, $pending > 0 ? 'warning' : 'success'),
            $this->stat('Disetujui', $this->countValue($approved), 'Pengajuan diterima', Heroicon::OutlinedCheckCircle, 'success'),
            $this->stat($hasDateRange ? 'Izin dalam periode' : 'Izin aktif hari ini', $this->countValue($activeQuery->count()), $hasDateRange ? 'Pengajuan disetujui dalam range' : 'Sedang berlangsung', Heroicon::OutlinedCalendarDays, 'info'),
        ];
    }
}
