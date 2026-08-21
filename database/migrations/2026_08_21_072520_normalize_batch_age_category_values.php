<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->categoryMappings() as $legacyValue => $currentValue) {
            DB::table('batches')
                ->where('age_category', $legacyValue)
                ->update(['age_category' => $currentValue]);
        }
    }

    public function down(): void
    {
        foreach ($this->categoryMappings() as $legacyValue => $currentValue) {
            DB::table('batches')
                ->where('age_category', $currentValue)
                ->update(['age_category' => $legacyValue]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function categoryMappings(): array
    {
        return [
            'KU-8' => 'U-8',
            'KU-10' => 'U-10',
            'KU-12' => 'U-12',
            'KU-14' => 'U-14',
            'KU-16' => 'U-16',
            'KU-18' => 'U-18',
            'KU-19' => 'U-19',
        ];
    }
};
