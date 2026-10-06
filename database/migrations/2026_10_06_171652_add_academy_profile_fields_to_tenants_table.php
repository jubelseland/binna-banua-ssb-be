<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('academy_code', 30)->nullable()->after('slug');
            $table->string('owner_name', 150)->nullable()->after('academy_code');
            $table->date('founded_at')->nullable()->after('owner_name');
            $table->string('short_name', 80)->nullable()->after('founded_at');
            $table->string('official_nickname', 100)->nullable()->after('short_name');
            $table->text('description')->nullable()->after('official_nickname');
            $table->boolean('is_verified')->default(false)->after('description');
            $table->json('admin_contacts')->nullable()->after('is_verified');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn([
                'academy_code',
                'owner_name',
                'founded_at',
                'short_name',
                'official_nickname',
                'description',
                'is_verified',
                'admin_contacts',
            ]);
        });
    }
};
