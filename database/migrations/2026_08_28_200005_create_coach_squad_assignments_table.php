<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_squad_assignments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('squad_id')->constrained('squads')->cascadeOnDelete();
            $table->foreignUuid('coach_profile_id')->constrained('coach_profiles')->cascadeOnDelete();
            $table->string('assignment_type', 20);
            $table->date('starts_at');
            $table->date('ends_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'squad_id', 'assignment_type']);
            $table->index(['tenant_id', 'coach_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_squad_assignments');
    }
};
