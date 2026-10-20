<?php

namespace App\Services;

use App\DTOs\ModeSwitchPreflightResult;
use App\Enums\DeploymentMode;
use App\Jobs\AutoCompleteOpenedTrainingSessions;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class ModeSwitchPreflight
{
    /** @var array<int, class-string> */
    private const MODE_INDEPENDENT_QUEUE_JOBS = [
        AutoCompleteOpenedTrainingSessions::class,
    ];

    /** @var array<int, string> */
    private const HISTORY_TABLES = [
        'btn_api_requests',
        'btn_merchant_routing_history',
        'btn_payment_events',
        'btn_virtual_account_identities',
        'btn_virtual_accounts',
        'bank_receipts',
        'saas_invoices',
        'saas_invoice_items',
        'saas_invoice_reminders',
        'saas_invoice_reactivations',
        'saas_payment_attempts',
        'saas_payments',
        'saas_subscriptions',
        'saas_subscription_terms',
        'saas_trial_grants',
        'saas_reconciliation_exceptions',
        'saas_reconciliation_evidence',
        'saas_settlement_statement_lines',
        'saas_financial_adjustments',
        'saas_financial_audits',
        'saas_bulk_assignments',
        'saas_bulk_assignment_items',
        'student_payment_checkouts',
        'student_payment_receipts',
        'student_payment_exceptions',
        'bank_account_replacements',
    ];

    /** @var array<int, string> */
    private const UNSNAPSHOTTED_BILLING_TABLES = [
        'finance_payment_attempts',
        'finance_payments',
    ];

    public function evaluate(DeploymentMode $target): ModeSwitchPreflightResult
    {
        $setting = PlatformSetting::query()->find(1);
        $blockers = [];

        $checkedHistoryTables = 0;

        foreach (self::HISTORY_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $checkedHistoryTables++;

            try {
                $count = DB::table($table)->count();
            } catch (Throwable) {
                $blockers[] = "Riwayat pada {$table} tidak dapat diperiksa.";

                continue;
            }

            if ($count > 0) {
                $blockers[] = "Tabel {$table} berisi {$count} record sehingga riwayat merchant/rekening belum aman dipindahkan.";
            }
        }

        if ($checkedHistoryTables === 0 && ! app()->environment('local', 'testing')) {
            $blockers[] = 'Tabel bukti riwayat BTN tidak tersedia; keamanan operasional tidak dapat diverifikasi.';
        }

        foreach (self::UNSNAPSHOTTED_BILLING_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            try {
                $count = DB::table($table)->count();
            } catch (Throwable) {
                $blockers[] = "Kewajiban historis pada {$table} tidak dapat diperiksa.";

                continue;
            }

            if ($count > 0) {
                $blockers[] = "{$count} record pada {$table} belum memiliki snapshot mode/rute immutable Phase 04A.";
            }
        }

        if (Schema::hasTable('btn_va_lifecycle_operations')) {
            try {
                $unresolvedOperations = DB::table('btn_va_lifecycle_operations')
                    ->whereIn('status', ['prepared', 'sending', 'unknown'])
                    ->count();

                if ($unresolvedOperations > 0) {
                    $blockers[] = "Terdapat {$unresolvedOperations} operasi BTN VA yang belum memiliki hasil pasti.";
                }
            } catch (Throwable) {
                $blockers[] = 'Operasi BTN VA yang belum selesai tidak dapat diperiksa.';
            }
        }

        if (Schema::hasTable('btn_va_lifecycle_accounts')) {
            try {
                $activeAccounts = DB::table('btn_va_lifecycle_accounts')->where('status', 'active')->count();

                if ($activeAccounts > 0) {
                    $blockers[] = "Terdapat {$activeAccounts} VA aktif dengan snapshot merchant/rute yang harus dipertahankan sebelum pergantian mode.";
                }
            } catch (Throwable) {
                $blockers[] = 'VA aktif dan snapshot merchant/rute tidak dapat diperiksa.';
            }
        }

        if (Schema::hasTable('jobs')) {
            $unclassifiedJobs = DB::table('jobs')
                ->pluck('payload')
                ->filter(function (mixed $payload): bool {
                    $decodedPayload = json_decode((string) $payload, true);
                    $jobClass = is_array($decodedPayload) ? ($decodedPayload['displayName'] ?? null) : null;

                    return ! is_string($jobClass) || ! in_array($jobClass, self::MODE_INDEPENDENT_QUEUE_JOBS, true);
                })
                ->count();

            if ($unclassifiedJobs > 0) {
                $blockers[] = "Antrian berisi {$unclassifiedJobs} job yang jenis dan dampak billing/provider-nya belum dapat dibuktikan aman.";
            }
        }

        if (Schema::hasTable('failed_jobs')) {
            $failedJobs = DB::table('failed_jobs')->count();

            if ($failedJobs > 0) {
                $blockers[] = "Terdapat {$failedJobs} failed job yang dampak billing/provider-nya belum dapat diperiksa.";
            }
        }

        return new ModeSwitchPreflightResult($blockers === [], $blockers, $setting === null ? 0 : (int) $setting->version);
    }
}
