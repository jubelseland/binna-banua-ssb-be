<?php

namespace App\Filament\App\Resources\Scholarships;

use App\Filament\App\Resources\TenantResource;
use App\Models\Scholarship;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ScholarshipResource extends TenantResource
{
    protected static ?string $model = Scholarship::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'Beasiswa';

    protected static ?string $modelLabel = 'Beasiswa';

    protected static ?string $pluralModelLabel = 'Beasiswa';

    protected static string $viewPermission = 'scholarship.view';

    protected static ?string $createPermission = 'scholarship.manage';

    protected static ?string $updatePermission = 'scholarship.manage';

    protected static array $formFields = ['name' => 'text', 'discount_type' => 'text', 'discount_value' => 'number', 'is_active' => 'boolean', 'notes' => 'textarea'];

    protected static array $tableFields = ['name' => 'text', 'discount_type' => 'badge', 'discount_value' => 'text', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function getRelations(): array
    {
        return [RelationManagers\ScholarshipBillTypesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageScholarships::route('/'),
        ];
    }
}
