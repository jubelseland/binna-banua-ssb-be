<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('schedule_template_id')->nullable()->constrained('training_schedule_templates')->nullOnDelete();
            $table->foreignUuid('squad_id')->constrained('squads')->restrictOnDelete();
            $table->foreignUuid('coach_profile_id')->nullable()->constrained('coach_profiles')->nullOnDelete();
            $table->date('session_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location', 150)->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['schedule_template_id', 'session_date']);
            $table->index(['tenant_id', 'session_date', 'status']);
            $table->index(['squad_id', 'session_date']);
            $table->index(['coach_profile_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_sessions');
    }
};
