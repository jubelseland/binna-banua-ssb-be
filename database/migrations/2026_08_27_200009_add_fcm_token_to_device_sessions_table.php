<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_sessions', function (Blueprint $table): void {
            $table->string('fcm_token', 512)->nullable()->unique()->after('platform');
        });
    }

    public function down(): void
    {
        Schema::table('device_sessions', function (Blueprint $table): void {
            $table->dropUnique(['fcm_token']);
            $table->dropColumn('fcm_token');
        });
    }
};
