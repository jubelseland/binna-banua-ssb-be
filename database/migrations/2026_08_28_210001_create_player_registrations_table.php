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
        Schema::create('player_registrations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('age_group_id')->nullable()->constrained('age_groups')->nullOnDelete();
            $table->foreignUuid('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('registration_number', 30)->unique();
            $table->string('status', 30)->index();
            $table->string('player_name', 150);
            $table->unsignedSmallInteger('birth_year');
            $table->string('gender', 20)->nullable();
            $table->text('address')->nullable();
            $table->text('medical_notes')->nullable();
            $table->string('guardian_name', 150);
            $table->string('guardian_relation', 30);
            $table->string('guardian_phone', 30)->nullable();
            $table->string('guardian_email', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('status_token_hash', 64)->unique();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('player_registrations');
    }
};
