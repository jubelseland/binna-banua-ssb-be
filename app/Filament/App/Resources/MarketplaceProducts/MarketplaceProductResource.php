<?php

namespace App\Filament\App\Resources\MarketplaceProducts;

use App\Filament\App\Resources\TenantResource;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceProduct;
use App\Models\User;
use App\Services\MarketplaceProductService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MarketplaceProductResource extends TenantResource
{
    protected static ?string $model = MarketplaceProduct::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Toko Merchandise';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Data Produk';

    protected static ?string $modelLabel = 'Data Produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static string $viewPermission = 'marketplace.product.view';

    protected static ?string $createPermission = 'marketplace.product.manage';

    protected static ?string $updatePermission = 'marketplace.product.manage';

    protected static array $formFields = [
        'marketplace_category_id' => ['type' => 'relation', 'model' => 'App\Models\MarketplaceCategory', 'display' => 'name_id', 'display_accessor' => true],
        'name_id' => 'text',
        'description_id' => 'textarea',
        'image_path' => ['type' => 'image', 'label' => 'Gambar produk', 'directory' => 'marketplace-products'],
        'price' => ['type' => 'number', 'label' => 'Harga dasar (produk tanpa varian)'],
        'is_active' => 'boolean',
    ];

    protected static array $tableFields = ['name_id' => 'text', 'category.name_id' => 'text', 'price' => 'text', 'stock_quantity' => 'text', 'is_active' => 'badge'];

    protected static array $filters = [];

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formComponents());
    }

    /** @return array<int, Component> */
    public static function formComponents(): array
    {
        return [
            Select::make('marketplace_category_id')
                ->label('Kategori')
                ->options(fn (): array => MarketplaceCategory::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->mapWithKeys(fn (MarketplaceCategory $category): array => [$category->getKey() => $category->name_id])
                    ->all())
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('name_id')
                ->label('Nama produk')
                ->placeholder('Contoh: Jersey Latihan SSB')
                ->required()
                ->maxLength(200),
            Textarea::make('description_id')
                ->label('Deskripsi produk')
                ->placeholder('Tuliskan informasi singkat produk.')
                ->rows(4),
            static::makeFormComponent('image_path', [
                'type' => 'image',
                'label' => 'Gambar produk',
                'directory' => 'marketplace-products',
            ]),
            TextInput::make('price')
                ->label('Harga dasar')
                ->prefix('Rp')
                ->numeric()
                ->minValue(0)
                ->required()
                ->helperText('Dipakai untuk produk tanpa varian. Harga varian dapat diatur terpisah.'),
            TextInput::make('stock_quantity')
                ->label('Stok umum')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->helperText('Dipakai untuk produk tanpa varian.'),
            Toggle::make('is_active')
                ->label('Status aktif')
                ->default(true),
        ];
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->columns([
                TextColumn::make('name_id')
                    ->label('Nama produk')
                    ->state(fn (MarketplaceProduct $record): ?string => $record->name_id),
                TextColumn::make('category.name_id')
                    ->label('Kategori')
                    ->state(fn (MarketplaceProduct $record): ?string => $record->category?->name_id),
                TextColumn::make('price')
                    ->label('Harga dasar')
                    ->formatStateUsing(fn (mixed $state): string => 'Rp' . number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('stock_quantity')
                    ->label('Stok umum')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->badge(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat produk'),
                Action::make('updateStock')
                    ->label('Ubah stok')
                    ->icon(Heroicon::OutlinedCube)
                    ->iconButton()
                    ->tooltip('Ubah stok')
                    ->schema([TextInput::make('stock_quantity')->label('Jumlah stok')->numeric()->integer()->minValue(0)->required()])
                    ->fillForm(fn (MarketplaceProduct $record): array => ['stock_quantity' => $record->stock_quantity])
                    ->visible(fn (MarketplaceProduct $record): bool => static::canManageStock($record))
                    ->action(function (MarketplaceProduct $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        abort_unless(static::canManageStock($record), 403);
                        app(MarketplaceProductService::class)->updateStock($user, $record, (int) $data['stock_quantity']);
                        Notification::make()->success()->title('Stok produk diperbarui')->send();
                    }),
            ]);
    }

    private static function canManageStock(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $record->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('marketplace.product.stock_update'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMarketplaceProducts::route('/'),
            'view' => Pages\ViewMarketplaceProduct::route('/{record}'),
        ];
    }

    public static function getRelations(): array
    {
        return [RelationManagers\MarketplaceProductVariantsRelationManager::class];
    }
}
