<?php

use App\Models\Student;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Age group rules key off birth_year, so rows created before that column
     * existed are derived from the legacy birthdate.
     */
    public function up(): void
    {
        Student::query()
            ->withoutGlobalScopes()
            ->withTrashed()
            ->whereNull('birth_year')
            ->whereNotNull('birthdate')
            ->chunkById(200, function ($students): void {
                foreach ($students as $student) {
                    $student->forceFill([
                        'birth_year' => (int) $student->birthdate->format('Y'),
                    ])->saveQuietly();
                }
            });
    }

    public function down(): void
    {
        // Derived data; nothing to restore.
    }
};
