<?php

namespace App\Filament\App\Widgets;

use App\Models\CoachAttendanceEntry;
use App\Models\EmployeeAttendanceEntry;
use Filament\Support\Icons\Heroicon;

class EmployeeAttendanceSummaryStats extends ModuleSummaryStats
{
    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $today = today();
        $employeeToday = EmployeeAttendanceEntry::query()
            ->where('tenant_id', $tenantId)
            ->whereDate('attendance_date', $today);
        $coachToday = CoachAttendanceEntry::query()
            ->where('tenant_id', $tenantId)
            ->whereDate('check_in_at', $today);
        $total = (clone $employeeToday)->whereNotNull('check_in_at')->count() + (clone $coachToday)->count();
        $onTime = (clone $employeeToday)->where('status', 'present')->count() + (clone $coachToday)->where('status', 'present')->count();
        $late = (clone $employeeToday)->where('status', 'late')->count() + (clone $coachToday)->where('status', 'late')->count();
        $pendingCheckout = (clone $employeeToday)->whereNotNull('check_in_at')->whereNull('check_out_at')->count()
            + (clone $coachToday)->whereNotNull('check_in_at')->whereNull('check_out_at')->count();

        return [
            $this->stat('Check-in hari ini', $this->countValue($total), 'Official dan pelatih', Heroicon::OutlinedIdentification, 'primary'),
            $this->stat('Tepat waktu', $this->countValue($onTime), 'Status hadir', Heroicon::OutlinedCheckCircle, 'success'),
            $this->stat('Terlambat', $this->countValue($late), 'Perlu perhatian', Heroicon::OutlinedClock, $late > 0 ? 'warning' : 'success'),
            $this->stat('Belum check-out', $this->countValue($pendingCheckout), 'Masih aktif hari ini', Heroicon::OutlinedArrowPath, $pendingCheckout > 0 ? 'warning' : 'success'),
        ];
    }
}
