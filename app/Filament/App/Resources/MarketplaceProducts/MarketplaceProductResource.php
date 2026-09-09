<?php

namespace App\Filament\App\Resources\MarketplaceProducts;

use App\Filament\App\Resources\TenantResource;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use App\Models\MarketplaceProductVariantSize;
use App\Models\User;
use App\Services\MarketplaceProductService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** @extends TenantResource<MarketplaceProduct> */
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

    protected static ?string $deletePermission = 'marketplace.product.manage';

    protected static array $formFields = [];

    protected static array $tableFields = [];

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
                ->options(function (): array {
                    $user = auth()->user();
                    $tenantId = $user instanceof User ? $user->getAttribute('tenant_id') : null;

                    return MarketplaceCategory::query()
                        ->where('tenant_id', $tenantId)
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get()
                        ->mapWithKeys(fn (MarketplaceCategory $category): array => [$category->getKey() => $category->name_id])
                        ->all();
                })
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
            self::moneyInput('price', 'Harga dasar')
                ->required()
                ->helperText('Dipakai jika harga ukuran tidak diisi.'),
            TextInput::make('stock_quantity')
                ->label('Stok produk tanpa varian')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0),
            Toggle::make('is_active')
                ->label('Status aktif')
                ->default(true),
            Repeater::make('variants')
                ->label('Varian produk')
                ->relationship()
                ->schema(fn (Get $get): array => self::variantFormComponents($get->string('../name_id', true)))
                ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                    $user = auth()->user();
                    $tenantId = $user instanceof User ? $user->getAttribute('tenant_id') : null;

                    abort_unless(is_string($tenantId) && $tenantId !== '', 403);

                    return [...$data, 'tenant_id' => $tenantId];
                })
                ->columns(2)
                ->columnSpanFull()
                ->collapsible()
                ->itemLabel(fn (array $state): string => self::variantItemLabel($state))
                ->addActionLabel('Tambah varian')
                ->visible(fn (string $operation): bool => $operation !== 'view'),
        ];
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Gambar')
                    ->disk('s3')
                    ->visibility('public')
                    ->square()
                    ->imageSize(48),
                TextColumn::make('name_id')
                    ->label('Nama produk')
                    ->state(fn (MarketplaceProduct $record): ?string => $record->name_id),
                TextColumn::make('category.name_id')
                    ->label('Kategori')
                    ->state(fn (MarketplaceProduct $record): ?string => $record->category instanceof MarketplaceCategory ? $record->category->name_id : null),
                TextColumn::make('variant_skus')
                    ->label('SKU')
                    ->state(fn (MarketplaceProduct $record): string => $record->variants->pluck('sku')->filter()->implode(', ') ?: '-'),
                TextColumn::make('stock_quantity')
                    ->label('Stok tanpa varian')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('variant_sizes_sum_stock_quantity')
                    ->label('Total stok varian')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->badge(),
            ])
            ->recordActions([
                Action::make('editProduct')
                    ->label('Edit Produk')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit produk')
                    ->url(fn (MarketplaceProduct $record): string => static::getUrl('edit', ['record' => $record]))
                    ->visible(fn (MarketplaceProduct $record): bool => static::canEdit($record)),
                Action::make('addProductStock')
                    ->label('Tambah Stok Produk')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconButton()
                    ->tooltip('Tambah stok produk tanpa varian')
                    ->schema([
                        Placeholder::make('current_stock')
                            ->label('Stok saat ini')
                            ->content(fn (MarketplaceProduct $record): string => number_format((int) $record->stock_quantity, 0, ',', '.') . ' pcs'),
                        TextInput::make('stock_quantity')
                            ->label('Jumlah stok tambahan')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),
                    ])
                    ->action(function (MarketplaceProduct $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canUpdateStock($record), 403);

                        app(MarketplaceProductService::class)->addStock($user, $record, (int) $data['stock_quantity']);
                        Notification::make()->success()->title('Stok produk berhasil ditambahkan')->send();
                    })
                    ->visible(fn (MarketplaceProduct $record): bool => static::canUpdateStock($record)),
                Action::make('updateVariantStock')
                    ->label('Tambah Stok Varian')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconButton()
                    ->tooltip('Tambah stok per varian')
                    ->schema(fn (MarketplaceProduct $record): array => [
                        Select::make('variant_size_id')
                            ->label('Varian dan ukuran')
                            ->options(static::variantSizeOptions($record))
                            ->live()
                            ->searchable()
                            ->preload()
                            ->required(),
                        Placeholder::make('current_stock')
                            ->label('Stok saat ini')
                            ->content(fn (Get $get): string => static::variantSizeStockLabel($record, $get('variant_size_id'))),
                        TextInput::make('stock_quantity')
                            ->label('Jumlah stok tambahan')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),
                    ])
                    ->action(function (MarketplaceProduct $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canUpdateStock($record), 403);

                        $variantSize = MarketplaceProductVariantSize::query()
                            ->where('tenant_id', $user->tenant_id)
                            ->whereKey($data['variant_size_id'] ?? null)
                            ->whereHas('variant', fn (Builder $query): Builder => $query->where('marketplace_product_id', $record->getKey()))
                            ->first();

                        abort_unless($variantSize instanceof MarketplaceProductVariantSize, 404);

                        app(MarketplaceProductService::class)->addVariantSizeStock($user, $variantSize, (int) $data['stock_quantity']);
                        Notification::make()->success()->title('Stok varian berhasil ditambahkan')->send();
                    })
                    ->visible(fn (MarketplaceProduct $record): bool => static::canUpdateStock($record)),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus produk')
                    ->visible(fn (MarketplaceProduct $record): bool => static::canDelete($record)),
            ]);
    }

    /** @return array<int, Component> */
    public static function variantFormComponents(?string $productName = null): array
    {
        return [
            TextInput::make('name')
                ->label('Nama varian')
                ->placeholder('Contoh: Home Jersey')
                ->required()
                ->maxLength(100),
            TextInput::make('sku')
                ->label('SKU')
                ->default(fn (): string => MarketplaceProductVariant::generateUniqueSku($productName))
                ->required()
                ->maxLength(100)
                ->regex('/^SKU-[A-Z0-9-]+-[A-Z0-9]{12}$/')
                ->unique(table: MarketplaceProductVariant::class, column: 'sku', ignoreRecord: true)
                ->placeholder('Contoh: SKU-JERSEY-LATIHAN-XXXXXXXXXXXX')
                ->helperText('SKU dibuat dari nama produk dan 12 karakter unik.'),
            static::makeFormComponent('image_path', [
                'type' => 'image',
                'label' => 'Foto varian',
                'directory' => 'marketplace-product-variants',
            ]),
            CheckboxList::make('size_selection')
                ->label('Pilih ukuran')
                ->options(self::sizeOptions())
                ->columns(4)
                ->live()
                ->dehydrated(false)
                ->afterStateHydrated(function (CheckboxList $component, Get $get, ?MarketplaceProductVariant $record): void {
                    $selectedSizes = [];

                    foreach ($get('sizes') ?? [] as $existingSize) {
                        if (is_array($existingSize) && is_string($existingSize['size'] ?? null)) {
                            $selectedSizes[] = $existingSize['size'];
                        }
                    }

                    if ($selectedSizes === [] && $record instanceof MarketplaceProductVariant) {
                        $selectedSizes = $record->sizes()->pluck('size')->all();
                    }

                    $component->state($selectedSizes);
                })
                ->afterStateUpdated(function (Set $set, Get $get, ?array $state): void {
                    $existingSizes = [];

                    foreach ($get('sizes') ?? [] as $existingSize) {
                        if (is_array($existingSize) && is_string($existingSize['size'] ?? null)) {
                            $existingSizes[$existingSize['size']] = $existingSize;
                        }
                    }

                    $set('sizes', array_map(function (string $size) use ($existingSizes): array {
                        return [
                            'size' => $size,
                            'price' => $existingSizes[$size]['price'] ?? null,
                            'stock_quantity' => $existingSizes[$size]['stock_quantity'] ?? 0,
                            'is_active' => $existingSizes[$size]['is_active'] ?? true,
                        ];
                    }, $state ?? []));
                })
                ->columnSpanFull(),
            Repeater::make('sizes')
                ->label('Harga dan stok per ukuran')
                ->relationship()
                ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                    $user = auth()->user();
                    $tenantId = $user instanceof User ? $user->getAttribute('tenant_id') : null;

                    abort_unless(is_string($tenantId) && $tenantId !== '', 403);

                    return [...$data, 'tenant_id' => $tenantId];
                })
                ->schema([
                    TextInput::make('size')
                        ->label('Ukuran')
                        ->readOnly()
                        ->dehydrated()
                        ->required(),
                    self::moneyInput('price', 'Harga ukuran')
                        ->formatStateUsing(function (mixed $state, ?MarketplaceProductVariantSize $record): mixed {
                            $rawPrice = $record?->getRawOriginal('price');

                            return filled($rawPrice) ? number_format((float) $rawPrice, 0, ',', '.') : null;
                        })
                        ->helperText('Kosongkan untuk memakai harga dasar.'),
                    TextInput::make('stock_quantity')
                        ->label('Stok ukuran')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Ukuran aktif')
                        ->default(true),
                ])
                ->columns(2)
                ->columnSpanFull()
                ->minItems(1)
                ->required()
                ->itemLabel(fn (array $state): string => $state['size'] ?? 'Ukuran baru'),
            Toggle::make('is_active')
                ->label('Varian aktif')
                ->default(true),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('variants')
            ->withSum('variantSizes', 'stock_quantity');
    }

    private static function moneyInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('Rp')
            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
            ->stripCharacters('.')
            ->formatStateUsing(fn (mixed $state): mixed => filled($state) ? number_format((float) $state, 0, ',', '.') : $state)
            ->dehydrateStateUsing(fn (mixed $state): mixed => is_string($state) ? str_replace('.', '', $state) : $state)
            ->numeric()
            ->minValue(0);
    }

    /** @param array<string, mixed> $state */
    private static function variantItemLabel(array $state): string
    {
        $parts = array_filter([
            $state['name'] ?? null,
            $state['sku'] ?? null,
        ]);

        return filled($parts) ? implode(' - ', $parts) : 'Varian baru';
    }

    /** @return array<string, string> */
    public static function sizeOptions(): array
    {
        return [
            'XS' => 'XS',
            'S' => 'S',
            'M' => 'M',
            'L' => 'L',
            'XL' => 'XL',
            'XXL' => 'XXL',
            'XXXL' => 'XXXL',
            'ALL_SIZE' => 'All Size',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMarketplaceProducts::route('/'),
            'create' => Pages\CreateMarketplaceProduct::route('/create'),
            'edit' => Pages\EditMarketplaceProduct::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [RelationManagers\MarketplaceProductVariantsRelationManager::class];
    }

    /** @return array<string, string> */
    private static function variantSizeOptions(MarketplaceProduct $product): array
    {
        $options = [];

        foreach ($product->variants()->with('sizes')->get() as $variant) {
            foreach ($variant->sizes as $size) {
                $options[(string) $size->getKey()] = $variant->name . ' - ' . $size->size
                    . ' (Stok: ' . number_format((int) $size->stock_quantity, 0, ',', '.') . ')';
            }
        }

        return $options;
    }

    private static function variantSizeStockLabel(MarketplaceProduct $product, mixed $variantSizeId): string
    {
        if (blank($variantSizeId)) {
            return 'Pilih varian dan ukuran terlebih dahulu';
        }

        $stock = $product->variantSizes()
            ->whereKey($variantSizeId)
            ->value('stock_quantity');

        return $stock === null
            ? 'Stok tidak ditemukan'
            : number_format((int) $stock, 0, ',', '.') . ' pcs';
    }

    private static function canUpdateStock(MarketplaceProduct $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $record->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('marketplace.product.stock_update'));
    }
}
