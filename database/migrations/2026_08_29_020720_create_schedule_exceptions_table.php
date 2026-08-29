<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_exceptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('schedule_template_id')->nullable()->constrained('training_schedule_templates')->nullOnDelete();
            $table->foreignUuid('training_session_id')->nullable()->constrained('training_sessions')->nullOnDelete();
            $table->foreignUuid('squad_id')->nullable()->constrained('squads')->nullOnDelete();
            $table->foreignUuid('coach_profile_id')->nullable()->constrained('coach_profiles')->nullOnDelete();
            $table->string('type', 30);
            $table->date('applies_on');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('location', 150)->nullable();
            $table->string('status', 20)->default('applied');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'applies_on', 'type']);
            $table->index(['schedule_template_id', 'applies_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_exceptions');
    }
};
