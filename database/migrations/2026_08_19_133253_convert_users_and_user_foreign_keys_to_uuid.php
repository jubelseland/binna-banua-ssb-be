<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $userIdMap = $this->prepareUserIds();

        Schema::withoutForeignKeyConstraints(function () use ($userIdMap): void {
            $this->prepareUserReferenceColumns();
            $this->copyUserReferences($userIdMap);
            $this->normalizeUserReferenceNullability();
            $this->removeLegacyUserReferences();
            $this->convertUsersTable();
            $this->replaceUserReferenceColumns();
            $this->restoreUserForeignKeys();
        });
    }

    public function down(): void
    {
        throw new LogicException('Converting users.id from UUID back to an integer is irreversible.');
    }

    /**
     * @return array<string, string>
     */
    private function prepareUserIds(): array
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable();
        });

        $users = DB::table('users')->select(['id', 'uuid'])->get();

        foreach ($users as $user) {
            DB::table('users')
                ->where('id', $user->id)
                ->update(['uuid' => $user->uuid ?? (string) Str::uuid()]);
        }

        return DB::table('users')
            ->pluck('uuid', 'id')
            ->map(fn (mixed $uuid): string => (string) $uuid)
            ->all();
    }

    private function prepareUserReferenceColumns(): void
    {
        foreach (['imports', 'exports', 'team_user', 'coaches', 'students', 'parent_student'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->uuid('user_uuid')->nullable();
            });
        }

        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->string('tokenable_uuid', 36)->nullable();
        });
    }

    /** @param array<string, string> $userIdMap */
    private function copyUserReferences(array $userIdMap): void
    {
        foreach (['imports', 'exports', 'team_user', 'coaches', 'students', 'parent_student'] as $tableName) {
            $this->copyForeignKeyReferences($tableName, $userIdMap);
        }

        DB::table('personal_access_tokens')
            ->select(['id', 'tokenable_type', 'tokenable_id'])
            ->orderBy('id')
            ->each(function (object $token) use ($userIdMap): void {
                $legacyId = (string) $token->tokenable_id;
                $tokenableId = $token->tokenable_type === 'App\\Models\\User'
                    ? ($userIdMap[$legacyId] ?? throw new RuntimeException("User [{$legacyId}] referenced by a personal access token was not found."))
                    : $legacyId;

                DB::table('personal_access_tokens')
                    ->where('id', $token->id)
                    ->update(['tokenable_uuid' => $tokenableId]);
            });
    }

    /** @param array<string, string> $userIdMap */
    private function copyForeignKeyReferences(string $tableName, array $userIdMap): void
    {
        DB::table($tableName)
            ->select(['id', 'user_id'])
            ->orderBy('id')
            ->each(function (object $record) use ($tableName, $userIdMap): void {
                $legacyId = (string) $record->user_id;
                $uuid = $userIdMap[$legacyId] ?? throw new RuntimeException("User [{$legacyId}] referenced by [{$tableName}] was not found.");

                DB::table($tableName)
                    ->where('id', $record->id)
                    ->update(['user_uuid' => $uuid]);
            });
    }

    private function normalizeUserReferenceNullability(): void
    {
        foreach (['imports', 'exports', 'team_user', 'coaches', 'parent_student'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->uuid('user_uuid')->nullable(false)->change();
            });
        }

        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->string('tokenable_uuid', 36)->nullable(false)->change();
        });
    }

    private function removeLegacyUserReferences(): void
    {
        foreach (['imports', 'exports', 'team_user', 'coaches'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
            });
        }

        Schema::table('team_user', function (Blueprint $table): void {
            $table->dropUnique(['team_id', 'user_id']);
        });

        Schema::table('parent_student', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'student_id']);
        });

        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->dropIndex(['tokenable_type', 'tokenable_id']);
        });

        foreach (['imports', 'exports', 'team_user', 'coaches', 'students', 'parent_student'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('user_id');
            });
        }

        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->dropColumn('tokenable_id');
        });
    }

    private function convertUsersTable(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildUsersTableForSqlite();

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropPrimary();
            $table->renameColumn('id', 'legacy_id');
            $table->renameColumn('uuid', 'id');
            $table->primary('id');
            $table->dropColumn('legacy_id');
        });
    }

    private function rebuildUsersTableForSqlite(): void
    {
        Schema::create('users_uuid', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
            $table->foreignUuid('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('phone', 20)->nullable()->unique();
            $table->string('role', 20)->nullable()->index();
            $table->string('avatar_url', 255)->nullable();
            $table->boolean('is_active')->default(true);
        });

        DB::statement(<<<'SQL'
            INSERT INTO users_uuid (
                id, name, email, email_verified_at, password, remember_token,
                created_at, updated_at, tenant_id, phone, role, avatar_url, is_active
            )
            SELECT uuid, name, email, email_verified_at, password, remember_token,
                created_at, updated_at, tenant_id, phone, role, avatar_url, is_active
            FROM users
        SQL);

        Schema::drop('users');
        Schema::rename('users_uuid', 'users');
    }

    private function replaceUserReferenceColumns(): void
    {
        foreach (['imports', 'exports', 'team_user', 'coaches', 'students', 'parent_student'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->renameColumn('user_uuid', 'user_id');
            });
        }

        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->renameColumn('tokenable_uuid', 'tokenable_id');
        });
    }

    private function restoreUserForeignKeys(): void
    {
        Schema::table('imports', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('exports', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('team_user', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['team_id', 'user_id']);
        });

        Schema::table('coaches', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('parent_student', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'student_id']);
        });

        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->index(['tokenable_type', 'tokenable_id']);
        });
    }
};
