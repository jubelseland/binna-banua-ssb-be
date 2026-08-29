<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('squad_id')->nullable()->constrained('squads')->nullOnDelete();
            $table->string('type', 20);
            $table->string('title', 150);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('affects_training')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'starts_on', 'ends_on']);
            $table->index(['tenant_id', 'affects_training']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
