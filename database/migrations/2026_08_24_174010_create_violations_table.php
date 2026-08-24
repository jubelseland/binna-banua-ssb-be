<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignUuid('victim_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('category', 30);
            $table->string('severity', 10);
            $table->date('incident_date');
            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->string('status', 20)->default('dalam_proses');
            $table->foreignUuid('reported_by')->constrained('users')->restrictOnDelete();
            $table->string('visibility', 20)->default('private');
            $table->timestamps();

            $table->index(['tenant_id', 'incident_date']);
            $table->index(['tenant_id', 'category', 'severity']);
            $table->index(['tenant_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('violations');
    }
};
