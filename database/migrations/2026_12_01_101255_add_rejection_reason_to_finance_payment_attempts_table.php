<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('finance_payment_attempts', function (Blueprint $table): void {
            $table->text('rejection_reason')->nullable();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE finance_payment_attempts DROP CONSTRAINT IF EXISTS finance_payment_attempts_status_check');
            DB::statement("ALTER TABLE finance_payment_attempts ADD CONSTRAINT finance_payment_attempts_status_check CHECK (status IN ('pending', 'paid', 'failed', 'expired', 'cancelled', 'rejected'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('finance_payment_attempts')->where('status', 'rejected')->update(['status' => 'failed']);
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE finance_payment_attempts DROP CONSTRAINT IF EXISTS finance_payment_attempts_status_check');
            DB::statement("ALTER TABLE finance_payment_attempts ADD CONSTRAINT finance_payment_attempts_status_check CHECK (status IN ('pending', 'paid', 'failed', 'expired', 'cancelled'))");
        }

        Schema::table('finance_payment_attempts', function (Blueprint $table): void {
            $table->dropColumn('rejection_reason');
        });
    }
};
