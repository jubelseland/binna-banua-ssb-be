<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_student', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // The FK is added after users.id is converted to UUID.
            $table->uuid('user_id');
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('relation', 30)->nullable();
            $table->boolean('is_primary_contact')->default(true);
            $table->timestamps();

            $table->index('student_id');
            $table->index(['user_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_student');
    }
};
