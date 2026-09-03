<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Services\AutomaticSquadPromotionService;
use Illuminate\Console\Command;

class RunAutomaticSquadPromotion extends Command
{
    protected $signature = 'squads:promote-automatically {--tenant= : UUID tenant tertentu}';

    protected $description = 'Pindahkan siswa ke Tim tujuan berdasarkan jalur kenaikan aktif pada awal periode';

    public function handle(AutomaticSquadPromotionService $promotionService): int
    {
        $tenantId = $this->option('tenant');
        $today = now()->toDateString();
        $tenants = $tenantId
            ? Tenant::query()->whereKey($tenantId)->get()
            : Tenant::query()->where('status', 'active')->get();
        $total = 0;

        foreach ($tenants as $tenant) {
            $periods = $tenant->hasMany(TrainingPeriod::class)
                ->where('is_active', true)
                ->whereDate('start_date', '<=', $today)
                ->get();

            foreach ($periods as $period) {
                $run = $promotionService->runForPeriod($tenant, $period);

                if ($run === null) {
                    $this->warn("Tenant {$tenant->slug}: tidak ada akun aktif untuk mencatat kenaikan otomatis.");

                    continue;
                }

                $total += $run->promoted_count;
                $this->info("Tenant {$tenant->slug}, periode {$period->name}: {$run->promoted_count} siswa dipindahkan.");
            }
        }

        $this->info("Total {$total} siswa dipindahkan otomatis.");

        return self::SUCCESS;
    }
}
