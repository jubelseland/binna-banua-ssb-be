<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropPhoneUniqueIndex();

        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 30)->nullable()->change();
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('last_login_at');
            $table->string('phone', 20)->nullable()->unique()->change();
        });
    }

    private function dropPhoneUniqueIndex(): void
    {
        $indexName = collect(Schema::getIndexes('users'))
            ->first(fn (array $index): bool => $index['unique'] === true
                && $index['primary'] === false
                && $index['columns'] === ['phone']);

        if ($indexName === null) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($indexName): void {
            $table->dropUnique($indexName['name']);
        });
    }
};
