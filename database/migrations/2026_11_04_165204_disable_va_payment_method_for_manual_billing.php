<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('payment_methods')->where('code', 'va')->update(['is_active' => false]);
    }

    public function down(): void
    {
        DB::table('payment_methods')->where('code', 'va')->update(['is_active' => true]);
    }
};
