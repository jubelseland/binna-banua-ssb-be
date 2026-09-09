<?php

namespace App\Filament\App\Resources\MarketplaceCategories;

use App\Filament\App\Resources\TenantResource;
use App\Models\MarketplaceCategory;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MarketplaceCategoryResource extends TenantResource
{
    protected static ?string $model = MarketplaceCategory::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Toko Merchandise';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Kategori Produk';

    protected static ?string $modelLabel = 'Kategori Produk';

    protected static ?string $pluralModelLabel = 'Kategori Produk';

    protected static string $viewPermission = 'marketplace.category.view';

    protected static ?string $createPermission = 'marketplace.category.manage';

    protected static ?string $updatePermission = 'marketplace.category.manage';

    protected static array $formFields = ['name_id' => 'text', 'sort_order' => 'number', 'is_active' => 'boolean'];

    protected static array $tableFields = ['name_id' => 'text', 'sort_order' => 'text', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formComponents());
    }

    /** @return array<int, Component> */
    public static function formComponents(): array
    {
        return [
            TextInput::make('name_id')
                ->label('Nama kategori')
                ->placeholder('Contoh: Jersey, Celana, Aksesori')
                ->required()
                ->maxLength(150),
            TextInput::make('sort_order')
                ->label('Urutan tampil')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->helperText('Angka lebih kecil tampil lebih dahulu.'),
            Toggle::make('is_active')
                ->label('Status aktif')
                ->default(true),
        ];
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)->columns([
            TextColumn::make('name_id')
                ->label('Nama kategori')
                ->state(fn (MarketplaceCategory $record): ?string => $record->name_id),
            TextColumn::make('sort_order')
                ->label('Urutan tampil')
                ->numeric()
                ->sortable(),
            TextColumn::make('is_active')
                ->label('Status')
                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                ->badge(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMarketplaceCategories::route('/'),
        ];
    }
}
