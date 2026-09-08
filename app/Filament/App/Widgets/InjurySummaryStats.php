<?php

namespace App\Filament\App\Widgets;

use App\Models\Injury;
use Filament\Support\Icons\Heroicon;

class InjurySummaryStats extends ModuleSummaryStats
{
    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $query = Injury::query()->where('tenant_id', $tenantId);
        $pending = (clone $query)->where('status', Injury::STATUS_PENDING)->distinct('student_id')->count('student_id');
        $approved = (clone $query)->where('status', Injury::STATUS_APPROVED)->distinct('student_id')->count('student_id');
        $rejected = (clone $query)->where('status', Injury::STATUS_REJECTED)->distinct('student_id')->count('student_id');

        return [
            $this->stat('Menunggu persetujuan', $this->countValue($pending), 'Laporan cedera yang belum diproses', Heroicon::OutlinedClock, $pending > 0 ? 'warning' : 'success'),
            $this->stat('Total siswa tercatat', $this->countValue((clone $query)->distinct('student_id')->count('student_id')), 'Siswa unik dengan riwayat cedera', Heroicon::OutlinedUsers, 'primary'),
            $this->stat('Disetujui', $this->countValue($approved), 'Laporan cedera yang disetujui', Heroicon::OutlinedCheckCircle, 'success'),
            $this->stat('Ditolak', $this->countValue($rejected), 'Laporan cedera yang ditolak', Heroicon::OutlinedExclamationTriangle, $rejected > 0 ? 'danger' : 'success'),
        ];
    }
}
