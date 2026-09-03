<?php

namespace App\Filament\App\Resources\MarketplaceCategories;

use App\Filament\App\Resources\TenantResource;
use App\Models\MarketplaceCategory;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class MarketplaceCategoryResource extends TenantResource
{
    protected static ?string $model = MarketplaceCategory::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Marketplace';

    protected static ?string $navigationLabel = 'Kategori Marketplace';

    protected static ?string $modelLabel = 'Kategori Marketplace';

    protected static ?string $pluralModelLabel = 'Kategori Marketplace';

    protected static string $viewPermission = 'marketplace.category.view';

    protected static ?string $createPermission = 'marketplace.category.manage';

    protected static ?string $updatePermission = 'marketplace.category.manage';

    protected static array $formFields = ['name_indonesian' => 'text', 'name_english' => 'text', 'sort_order' => 'number', 'is_active' => 'boolean'];

    protected static array $tableFields = ['name_indonesian' => 'text', 'name_english' => 'text', 'sort_order' => 'text', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMarketplaceCategories::route('/'),
        ];
    }
}
