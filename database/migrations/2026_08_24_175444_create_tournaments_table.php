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
        Schema::create('tournaments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->uuid('parent_tournament_id')->nullable();
            $table->string('name', 150);
            $table->string('location', 150)->nullable();
            $table->string('age_category', 20)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->string('external_source', 50)->nullable();
            $table->string('status', 20)->default('upcoming');
            $table->timestamps();

            $table->index(['tenant_id', 'start_date']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::table('tournaments', function (Blueprint $table): void {
            $table->foreign('parent_tournament_id')
                ->references('id')
                ->on('tournaments')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tournaments');
    }
};
