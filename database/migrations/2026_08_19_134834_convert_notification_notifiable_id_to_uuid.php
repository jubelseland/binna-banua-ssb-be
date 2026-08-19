<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->string('notifiable_uuid', 36)->nullable();
        });

        DB::table('notifications')
            ->select(['id', 'notifiable_id'])
            ->orderBy('id')
            ->each(function (object $notification): void {
                DB::table('notifications')
                    ->where('id', $notification->id)
                    ->update(['notifiable_uuid' => (string) $notification->notifiable_id]);
            });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex(['notifiable_type', 'notifiable_id']);
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->string('notifiable_uuid', 36)->nullable(false)->change();
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropColumn('notifiable_id');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->renameColumn('notifiable_uuid', 'notifiable_id');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['notifiable_type', 'notifiable_id']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Converting notification notifiable IDs from UUID strings back to integers is irreversible.');
    }
};
