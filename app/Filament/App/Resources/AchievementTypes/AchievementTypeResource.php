<?php

namespace App\Filament\App\Resources\AchievementTypes;

use App\Filament\App\Resources\TenantResource;
use App\Models\AchievementType;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class AchievementTypeResource extends TenantResource
{
    protected static ?string $model = AchievementType::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Raport & Prestasi';

    protected static ?string $navigationLabel = 'Achievement Types';

    protected static ?string $modelLabel = 'Achievement Types';

    protected static ?string $pluralModelLabel = 'Achievement Types';

    protected static string $viewPermission = 'achievement_type.view';

    protected static ?string $createPermission = 'achievement_type.manage';

    protected static ?string $updatePermission = 'achievement_type.manage';

    protected static ?string $deletePermission = 'achievement_type.manage';

    protected static array $formFields = ['name' => 'text', 'is_active' => 'boolean'];

    protected static array $tableFields = ['name' => 'text', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAchievementTypes::route('/'),
        ];
    }
}
