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
        $active = (clone $query)->whereNotIn('status', ['recovered', 'closed'])->distinct('student_id')->count('student_id');
        $monitoring = (clone $query)->where('status', 'monitoring')->distinct('student_id')->count('student_id');
        $referred = (clone $query)->where('status', 'referred')->distinct('student_id')->count('student_id');

        return [
            $this->stat('Siswa cedera aktif', $this->countValue($active), 'Belum pulih atau ditutup', Heroicon::OutlinedHeart, $active > 0 ? 'danger' : 'success'),
            $this->stat('Total siswa tercatat', $this->countValue((clone $query)->distinct('student_id')->count('student_id')), 'Siswa unik dengan riwayat cedera', Heroicon::OutlinedUsers, 'primary'),
            $this->stat('Dalam pemantauan', $this->countValue($monitoring), 'Perlu dipantau berkala', Heroicon::OutlinedClock, $monitoring > 0 ? 'warning' : 'success'),
            $this->stat('Dirujuk', $this->countValue($referred), 'Membutuhkan tindak lanjut', Heroicon::OutlinedExclamationTriangle, $referred > 0 ? 'danger' : 'success'),
        ];
    }
}
