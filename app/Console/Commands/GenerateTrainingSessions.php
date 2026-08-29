<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TrainingSessionGenerator;
use Illuminate\Console\Command;

class GenerateTrainingSessions extends Command
{
    protected $signature = 'training-sessions:generate {--days=14 : Jumlah hari ke depan} {--tenant= : UUID tenant tertentu}';

    protected $description = 'Generate sesi latihan dari template mingguan untuk jendela hari ke depan';

    public function handle(TrainingSessionGenerator $generator): int
    {
        $days = (int) $this->option('days');
        $tenantId = $this->option('tenant');

        $tenants = $tenantId
            ? Tenant::query()->whereKey($tenantId)->get()
            : Tenant::query()->where('status', 'active')->get();

        $total = 0;

        foreach ($tenants as $tenant) {
            $created = $generator->generateForTenant((string) $tenant->id, $days);
            $total += $created;
            $this->info("Tenant {$tenant->slug}: {$created} sesi baru");
        }

        $this->info("Total {$total} sesi latihan dibuat.");

        return self::SUCCESS;
    }
}
