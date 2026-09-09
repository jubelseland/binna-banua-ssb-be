<?php

namespace App\Filament\App\Widgets;

use App\Models\StudentAttendanceEntry;
use Filament\Support\Icons\Heroicon;

class StudentAttendanceSummaryStats extends ModuleSummaryStats
{
    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $query = StudentAttendanceEntry::query()
            ->where('tenant_id', $tenantId)
            ->whereDate('checked_at', today());
        $total = (clone $query)->count();
        $present = (clone $query)->where('status', 'hadir')->count();
        $late = (clone $query)->where('status', 'terlambat')->count();
        $absent = (clone $query)->whereIn('status', ['izin', 'sakit', 'alpa'])->count();

        return [
            $this->stat('Catatan hari ini', $this->countValue($total), 'Absensi yang sudah dicatat', Heroicon::OutlinedClipboardDocumentCheck, 'primary'),
            $this->stat('Hadir', $this->countValue($present), $this->percentValue($present, $total) . ' dari total catatan', Heroicon::OutlinedCheckCircle, 'success'),
            $this->stat('Terlambat', $this->countValue($late), 'Perlu pembinaan', Heroicon::OutlinedClock, $late > 0 ? 'warning' : 'success'),
            $this->stat('Tidak hadir', $this->countValue($absent), 'Izin, sakit, atau alpa', Heroicon::OutlinedExclamationTriangle, $absent > 0 ? 'warning' : 'success'),
        ];
    }
}
