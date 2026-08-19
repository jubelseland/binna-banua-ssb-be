<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            // The FK is added after users.id is converted to UUID.
            $table->uuid('user_id')->nullable();
            $table->foreignUuid('batch_id')->constrained('batches')->restrictOnDelete();
            $table->string('name', 150);
            $table->date('birthdate');
            $table->string('gender', 10);
            $table->text('address')->nullable();
            $table->string('photo_url', 255)->nullable();
            $table->date('join_date');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
