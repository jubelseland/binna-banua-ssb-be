<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('device_sessions');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The device session module has been removed.
    }
};
