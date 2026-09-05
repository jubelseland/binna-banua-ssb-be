<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\AutomaticSquadPromotionService;
use Illuminate\Console\Command;

class RunAutomaticSquadPromotion extends Command
{
    protected $signature = 'squads:promote-automatically {--tenant= : UUID tenant tertentu} {--year= : Tahun promotion, default tahun berjalan}';

    protected $description = 'Pindahkan siswa ke Tim tujuan berdasarkan jalur kenaikan aktif setiap awal tahun';

    public function handle(AutomaticSquadPromotionService $promotionService): int
    {
        $tenantId = $this->option('tenant');
        $yearOption = $this->option('year');

        if ($yearOption === null && (now()->month !== 1 || now()->day !== 1)) {
            $this->info('Promotion tahunan hanya dijalankan pada 1 Januari. Gunakan --year untuk menjalankan tahun tertentu.');

            return self::SUCCESS;
        }

        $year = $yearOption === null ? now()->year : (int) $yearOption;
        $tenants = $tenantId
            ? Tenant::query()->whereKey($tenantId)->get()
            : Tenant::query()->where('status', 'active')->get();
        $total = 0;

        foreach ($tenants as $tenant) {
            $run = $promotionService->runForYear($tenant, $year);

            if ($run === null) {
                $this->warn("Tenant {$tenant->slug}: tidak ada akun aktif untuk mencatat kenaikan otomatis.");

                continue;
            }

            $total += $run->promoted_count;
            $this->info("Tenant {$tenant->slug}, tahun {$year}: {$run->promoted_count} siswa dipindahkan.");
        }

        $this->info("Total {$total} siswa dipindahkan otomatis.");

        return self::SUCCESS;
    }
}
