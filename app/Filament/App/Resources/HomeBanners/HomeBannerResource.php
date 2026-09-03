<?php

namespace App\Filament\App\Resources\HomeBanners;

use App\Filament\App\Resources\TenantResource;
use App\Models\HomeBanner;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class HomeBannerResource extends TenantResource
{
    protected static ?string $model = HomeBanner::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Manajemen Konten';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Banner Beranda';

    protected static ?string $modelLabel = 'Banner Beranda';

    protected static ?string $pluralModelLabel = 'Banner Beranda';

    protected static string $viewPermission = 'home_banner.view';

    protected static ?string $createPermission = 'home_banner.create';

    protected static ?string $updatePermission = 'home_banner.update';

    protected static ?string $deletePermission = 'home_banner.delete';

    protected static array $formFields = [
        'image_path' => [
            'type' => 'image',
            'label' => 'Banner',
            'directory' => 'home-banners',
            'required' => true,
        ],
        'sort_order' => 'number',
        'is_active' => 'boolean',
    ];

    protected static array $tableFields = ['image_path' => 'text', 'sort_order' => 'text', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageHomeBanners::route('/'),
        ];
    }
}
