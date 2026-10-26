<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE finance_bills DROP CONSTRAINT IF EXISTS finance_bills_status_check');
        DB::statement("ALTER TABLE finance_bills ADD CONSTRAINT finance_bills_status_check CHECK (status IN ('draft', 'issued', 'partially_paid', 'paid', 'scholarship_covered', 'overdue', 'cancelled'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE finance_bills DROP CONSTRAINT IF EXISTS finance_bills_status_check');
        DB::statement("ALTER TABLE finance_bills ADD CONSTRAINT finance_bills_status_check CHECK (status IN ('draft', 'issued', 'partially_paid', 'paid', 'overdue', 'cancelled'))");
    }
};
