<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('specialization', 100)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->text('coaching_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'employee_id']);
            $table->unique(['tenant_id', 'license_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_profiles');
    }
};
