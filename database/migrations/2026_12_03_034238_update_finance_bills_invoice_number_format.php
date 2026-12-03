<?php

use App\Models\FinanceBill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('finance_bills', function (Blueprint $table): void {
            $table->dropUnique('finance_bills_invoice_number_unique');
            $table->unique(['tenant_id', 'invoice_number'], 'finance_bills_tenant_id_invoice_number_unique');
        });

        DB::table('finance_bills')
            ->orderBy('tenant_id')
            ->orderBy('issued_at')
            ->orderBy('created_at')
            ->orderBy('id')
            ->chunk(200, function (Collection $bills): void {
                foreach ($bills as $bill) {
                    $currentInvoiceNumber = $bill->invoice_number;

                    if (is_string($currentInvoiceNumber) && preg_match(FinanceBill::INVOICE_NUMBER_PATTERN, $currentInvoiceNumber) === 1) {
                        continue;
                    }

                    $invoiceNumber = FinanceBill::generateInvoiceNumber(
                        $bill->tenant_id !== null ? (string) $bill->tenant_id : null,
                        $bill->issued_at ?? $bill->created_at ?? null,
                        (string) $bill->id,
                    );

                    DB::table('finance_bills')
                        ->where('id', $bill->id)
                        ->update(['invoice_number' => $invoiceNumber]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('finance_bills', function (Blueprint $table): void {
            $table->dropUnique('finance_bills_tenant_id_invoice_number_unique');
            $table->unique('invoice_number', 'finance_bills_invoice_number_unique');
        });
    }
};
