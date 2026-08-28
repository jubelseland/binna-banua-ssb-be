<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->string('player_number', 50)->nullable()->after('user_id');
            $table->unsignedSmallInteger('birth_year')->nullable()->after('name');
            $table->string('photo_path', 255)->nullable()->after('photo_url');
            $table->text('medical_notes')->nullable()->after('status');
            $table->unique(['tenant_id', 'player_number']);
            $table->unique('user_id');
            $table->index(['tenant_id', 'status']);
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->string('gender', 20)->nullable()->change();
            $table->uuid('batch_id')->nullable()->change();
            $table->date('birthdate')->nullable()->change();
            $table->date('join_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'player_number']);
            $table->dropUnique('students_user_id_unique');
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropColumn(['player_number', 'birth_year', 'photo_path', 'medical_notes']);
        });
    }
};
