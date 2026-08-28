<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Storage for the idempotency guard required by API contract section 2.
     * Replaying the same key returns the recorded summary instead of promoting twice.
     */
    public function up(): void
    {
        Schema::create('squad_promotion_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('training_period_id')->constrained('training_periods')->restrictOnDelete();
            $table->uuid('executed_by')->nullable();
            $table->string('idempotency_key', 100);
            $table->date('effective_date');
            $table->unsignedInteger('promoted_count')->default(0);
            $table->json('summary')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('squad_promotion_runs');
    }
};
