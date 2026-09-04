<?php

namespace App\Filament\App\Widgets;

use App\Models\Employee;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class EmployeeSummaryStats extends ModuleSummaryStats
{
    #[On('employee-summary-updated')]
    public function refreshSummary(): void
    {
    }

    protected function getStats(): array
    {
        $tenantId = $this->tenantId();

        if ($tenantId === null) {
            return [];
        }

        $query = Employee::query()->where('tenant_id', $tenantId);
        $total = (clone $query)->count();
        $active = (clone $query)->where('is_active', true)->count();
        $coaches = (clone $query)
            ->whereHas('user.roles', fn (Builder $roleQuery): Builder => $roleQuery->where('roles.code', 'pelatih'))
            ->count();
        $withoutAccount = (clone $query)->whereNull('user_id')->count();

        return [
            $this->stat('Total personel', $this->countValue($total), 'Pegawai dan pelatih', Heroicon::OutlinedUsers, 'primary'),
            $this->stat('Personel aktif', $this->countValue($active), 'Sedang bertugas', Heroicon::OutlinedCheckCircle, 'success'),
            $this->stat('Pelatih', $this->countValue($coaches), 'Memiliki peran pelatih', Heroicon::OutlinedAcademicCap, 'info'),
            $this->stat('Belum terhubung akun', $this->countValue($withoutAccount), 'Perlu dilengkapi', Heroicon::OutlinedExclamationTriangle, $withoutAccount > 0 ? 'warning' : 'success'),
        ];
    }
}
