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
        DB::table('finance_payment_attempts')
            ->where('status', 'pending')
            ->whereIn('finance_bill_id', DB::table('finance_bills')->select('id')->where('status', 'cancelled'))
            ->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}
};
