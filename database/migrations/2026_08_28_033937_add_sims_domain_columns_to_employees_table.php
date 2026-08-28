<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->foreignUuid('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
            $table->foreignUuid('user_id')->nullable()->after('tenant_id')->constrained('users')->nullOnDelete();
            $table->string('employee_number', 50)->nullable()->after('user_id');
            $table->string('full_name', 150)->nullable()->after('name');
            $table->string('employee_type', 30)->nullable()->after('full_name');
            $table->text('address')->nullable()->after('phone');
            $table->date('join_date')->nullable()->after('hire_date');
            $table->string('employment_status', 20)->nullable()->after('employment_type');
            $table->unique(['tenant_id', 'employee_number']);
            $table->unique(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropForeign(['tenant_id']);
            $table->dropForeign(['user_id']);
            $table->dropUnique(['tenant_id', 'employee_number']);
            $table->dropUnique(['tenant_id', 'user_id']);
            $table->dropIndex(['tenant_id', 'is_active']);
            $table->dropColumn([
                'tenant_id', 'user_id', 'employee_number', 'full_name', 'employee_type',
                'address', 'join_date', 'employment_status',
            ]);
        });
    }
};
