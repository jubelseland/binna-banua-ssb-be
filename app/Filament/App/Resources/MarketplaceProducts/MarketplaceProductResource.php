<?php

namespace App\Filament\App\Resources\MarketplaceProducts;

use App\Filament\App\Resources\TenantResource;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductSize;
use App\Models\MarketplaceProductVariant;
use App\Models\MarketplaceProductVariantSize;
use App\Models\User;
use App\Services\MarketplaceProductService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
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
            Section::make('Harga dasar produk')
                ->description('Harga dasar digunakan jika harga pada ukuran produk atau varian tidak diisi.')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            self::moneyInput('price', 'Harga dasar')
                                ->required()
                                ->helperText('Dipakai jika harga ukuran tidak diisi.')
                                ->columnSpan(1),
                            Toggle::make('is_active')
                                ->label('Status aktif')
                                ->default(true)
                                ->columnSpan(1),
                        ])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
            Section::make('Informasi produk')
                ->description('Lengkapi identitas dan kategori produk yang akan ditampilkan di toko.')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            Select::make('marketplace_category_id')
                                ->label('Kategori')
                                ->options(fn (): array => self::categoryOptions())
                                ->searchable()
                                ->preload()
                                ->required()
                                ->columnSpan(1),
                            TextInput::make('sort_order')
                                ->label('Urutan katalog')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->default(0)
                                ->required()
                                ->helperText('Angka lebih kecil tampil lebih dahulu.')
                                ->columnSpan(1),
                            TextInput::make('name_id')
                                ->label('Nama produk')
                                ->placeholder('Contoh: Jersey Latihan SSB')
                                ->required()
                                ->maxLength(200)
                                ->columnSpan(1),
                            TextInput::make('sku')
                                ->label('SKU produk utama')
                                ->default(fn (): string => MarketplaceProduct::generateUniqueSku())
                                ->required()
                                ->maxLength(100)
                                ->regex('/^SKU-[A-Z0-9-]+-[A-Z0-9]{12}$/')
                                ->unique(table: MarketplaceProduct::class, column: 'sku', ignoreRecord: true)
                                ->helperText('SKU dibuat otomatis dan dapat disesuaikan.')
                                ->columnSpan(1),
                            Textarea::make('description_id')
                                ->label('Deskripsi produk')
                                ->placeholder('Tuliskan informasi singkat produk.')
                                ->rows(4)
                                ->columnSpanFull(),
                        ])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
            Section::make('Media produk')
                ->description('Gunakan gambar produk yang jelas. Kosongkan saat edit jika tidak ingin mengganti gambar lama.')
                ->schema([
                    static::makeFormComponent('image_path', [
                        'type' => 'image',
                        'label' => 'Gambar produk',
                        'directory' => 'marketplace-products',
                        'helperText' => 'Format JPG, PNG, GIF, atau WebP. Maksimal 5 MB dan otomatis dikonversi ke WebP.',
                        'previewable' => false,
                    ])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
            Section::make('Ukuran dan stok produk utama')
                ->description('Pilih ukuran produk utama. Gunakan All Size jika produk tidak membedakan ukuran.')
                ->schema(static::productSizeFormComponents())
                ->columnSpanFull(),
            Section::make('Varian produk')
                ->description('Tambahkan varian, SKU, gambar, ukuran, harga, dan stok. Semua bagian varian dapat dibuka atau ditutup.')
                ->schema([
                    Repeater::make('variants')
                        ->relationship()
                        ->defaultItems(0)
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
                ])
                ->columnSpanFull(),
        ];
    }

    /** @return array<string, string> */
    private static function categoryOptions(bool $activeOnly = true): array
    {
        $user = auth()->user();
        $tenantId = $user instanceof User ? $user->getAttribute('tenant_id') : null;

        return MarketplaceCategory::query()
            ->where('tenant_id', $tenantId)
            ->when($activeOnly, fn (Builder $query): Builder => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (MarketplaceCategory $category): array => [(string) $category->getKey() => $category->name_id ?? ''])
            ->all();
    }

    public static function dateRangeFilter(): Filter
    {
        return Filter::make('date_range')
            ->label('Rentang tanggal dibuat')
            ->schema([
                DatePicker::make('date_from')->label('Dari tanggal')->native(false),
                DatePicker::make('date_until')->label('Sampai tanggal')->native(false)->afterOrEqual('date_from'),
            ])
            ->columns(2)
            ->query(fn (Builder $query, array $data): Builder => static::applyDateRangeFilter($query, $data))
            ->indicateUsing(fn (array $data): array => static::dateRangeIndicators($data));
    }

    /**
     * @param  Builder<MarketplaceProduct>  $query
     * @param  array<string, mixed>|string|null  $dateFrom
     * @return Builder<MarketplaceProduct>
     */
    public static function applyDateRangeFilter(Builder $query, array | string | null $dateFrom, ?string $dateUntil = null): Builder
    {
        if (is_array($dateFrom)) {
            $data = $dateFrom;
            $dateFrom = $data['date_from'] ?? $data['from'] ?? null;
            $dateUntil = $data['date_until'] ?? $data['until'] ?? null;
        }

        $bounds = static::tenantUtcDateBounds($dateFrom, $dateUntil);

        return $query
            ->when($bounds['from'] !== null, fn (Builder $productQuery): Builder => $productQuery->where('marketplace_products.created_at', '>=', $bounds['from']))
            ->when($bounds['until'] !== null, fn (Builder $productQuery): Builder => $productQuery->where('marketplace_products.created_at', '<=', $bounds['until']));
    }

    /**
     * @param  Builder<MarketplaceProduct>  $query
     * @return Builder<MarketplaceProduct>
     */
    public static function applyCategoryFilter(Builder $query, ?string $categoryId): Builder
    {
        return $query->when(filled($categoryId), fn (Builder $productQuery): Builder => $productQuery->where('marketplace_products.marketplace_category_id', $categoryId));
    }

    /**
     * @param  Builder<MarketplaceProduct>  $query
     * @return Builder<MarketplaceProduct>
     */
    public static function applyStatusFilter(Builder $query, ?string $status): Builder
    {
        return $query->when(
            in_array($status, ['active', 'inactive'], true),
            fn (Builder $productQuery): Builder => $productQuery->where('marketplace_products.is_active', $status === 'active'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    public static function dateRangeIndicators(array $data): array
    {
        $from = $data['date_from'] ?? null;
        $until = $data['date_until'] ?? null;

        if (blank($from) && blank($until)) {
            return [];
        }

        return ['Dibuat: ' . ($from ?: 'awal') . ' s/d ' . ($until ?: 'akhir')];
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
                    ->state(fn (MarketplaceProduct $record): ?string => $record->category instanceof MarketplaceCategory ? $record->category->name_id : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('variant_skus')
                    ->label('SKU')
                    ->state(fn (MarketplaceProduct $record): string => $record->variants
                        ->pluck('sku')
                        ->filter()
                        ->map(static fn (string $sku): string => self::formatSkuForTable($sku))
                        ->implode(', ') ?: '-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('stock_quantity')
                    ->label('Stok dasar')
                    ->state(fn (MarketplaceProduct $record): int => static::availableStockQuantity($record))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('variant_sizes_sum_stock_quantity')
                    ->label('Total stok varian')
                    ->state(fn (MarketplaceProduct $record): string => static::variantStockColumnState($record))
                    ->color(fn (MarketplaceProduct $record): ?string => static::variantStockColumnColor($record))
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(fn (): array => static::categoryOptions(false))
                    ->query(fn (Builder $query, array $data): Builder => static::applyCategoryFilter($query, $data['value'] ?? null)),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'inactive' => 'Nonaktif',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => static::applyStatusFilter($query, $data['value'] ?? null)),
                static::dateRangeFilter(),
            ])
            ->filtersFormColumns(1)
            ->filtersFormWidth(Width::Medium)
            ->recordActions([
                Action::make('editProduct')
                    ->label('Edit Produk')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit produk')
                    ->url(fn (MarketplaceProduct $record): string => static::getUrl('edit', ['record' => $record]))
                    ->visible(fn (MarketplaceProduct $record): bool => static::canEdit($record)),
                Action::make('addProductStock')
                    ->label('Tambah Stok Dasar')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconButton()
                    ->tooltip('Tambah stok dasar')
                    ->badge(fn (MarketplaceProduct $record): string => static::stockActionBadge((int) $record->stock_quantity))
                    ->badgeColor(fn (MarketplaceProduct $record): string => static::stockActionBadgeColor((int) $record->stock_quantity))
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
                    ->visible(fn (MarketplaceProduct $record): bool => static::canUpdateBaseStock($record)),
                Action::make('updateVariantStock')
                    ->label('Tambah Stok Varian')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconButton()
                    ->tooltip('Tambah stok per varian')
                    ->badge(fn (MarketplaceProduct $record): ?string => static::variantStockActionBadge($record))
                    ->badgeColor(fn (MarketplaceProduct $record): string => static::variantStockActionBadgeColor($record))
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
    public static function productSizeFormComponents(): array
    {
        return [
            CheckboxList::make('size_selection')
                ->label('Pilih ukuran')
                ->options(self::sizeOptions())
                ->columns(4)
                ->live()
                ->dehydrated(false)
                ->afterStateHydrated(function (CheckboxList $component, Get $get, ?MarketplaceProduct $record): void {
                    $selectedSizes = [];

                    foreach ($get('sizes') ?? [] as $existingSize) {
                        if (is_array($existingSize) && is_string($existingSize['size'] ?? null)) {
                            $selectedSizes[] = $existingSize['size'];
                        }
                    }

                    if ($selectedSizes === [] && $record instanceof MarketplaceProduct) {
                        $selectedSizes = $record->sizes()->pluck('size')->all();
                    }

                    $component->state(self::normalizeSelectedSizes($selectedSizes));
                })
                ->afterStateUpdated(function (Set $set, Get $get, ?array $state): void {
                    $selectedSizes = self::normalizeSelectedSizes($state ?? []);
                    $existingSizes = [];

                    foreach ($get('sizes') ?? [] as $existingSize) {
                        if (is_array($existingSize) && is_string($existingSize['size'] ?? null)) {
                            $existingSizes[$existingSize['size']] = $existingSize;
                        }
                    }

                    $set('size_selection', $selectedSizes);
                    $set('sizes', array_map(function (string $size) use ($existingSizes): array {
                        return [
                            'size' => $size,
                            'price' => $existingSizes[$size]['price'] ?? null,
                            'stock_quantity' => $existingSizes[$size]['stock_quantity'] ?? 0,
                            'is_active' => $existingSizes[$size]['is_active'] ?? true,
                        ];
                    }, $selectedSizes));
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
                        ->formatStateUsing(function (mixed $state, ?MarketplaceProductSize $record): mixed {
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
        ];
    }

    /** @return array<int, Component> */
    public static function variantFormComponents(?string $productName = null): array
    {
        return [
            TextInput::make('name')
                ->label('Nama varian')
                ->placeholder('Contoh: Home Jersey')
                ->required()
                ->maxLength(100)
                ->columnSpan(1),
            TextInput::make('sku')
                ->label('SKU')
                ->default(fn (): string => MarketplaceProductVariant::generateUniqueSku($productName))
                ->required()
                ->maxLength(100)
                ->regex('/^SKU-[A-Z0-9-]+-[A-Z0-9]{12}$/')
                ->unique(table: MarketplaceProductVariant::class, column: 'sku', ignoreRecord: true)
                ->placeholder('Contoh: SKU-JERSEY-LATIHAN-XXXXXXXXXXXX')
                ->helperText('SKU dibuat dari nama produk dan 12 karakter unik.')
                ->columnSpan(1),
            static::makeFormComponent('image_path', [
                'type' => 'image',
                'label' => 'Foto varian',
                'directory' => 'marketplace-product-variants',
                'helperText' => 'Opsional. Kosongkan jika varian menggunakan gambar utama produk.',
                'previewable' => false,
            ])
                ->columnSpanFull(),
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

                    $component->state(self::normalizeSelectedSizes($selectedSizes));
                })
                ->afterStateUpdated(function (Set $set, Get $get, ?array $state): void {
                    $selectedSizes = self::normalizeSelectedSizes($state ?? []);
                    $existingSizes = [];

                    foreach ($get('sizes') ?? [] as $existingSize) {
                        if (is_array($existingSize) && is_string($existingSize['size'] ?? null)) {
                            $existingSizes[$existingSize['size']] = $existingSize;
                        }
                    }

                    $set('size_selection', $selectedSizes);
                    $set('sizes', array_map(function (string $size) use ($existingSizes): array {
                        return [
                            'size' => $size,
                            'price' => $existingSizes[$size]['price'] ?? null,
                            'stock_quantity' => $existingSizes[$size]['stock_quantity'] ?? 0,
                            'is_active' => $existingSizes[$size]['is_active'] ?? true,
                        ];
                    }, $selectedSizes));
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
                ->default(true)
                ->columnSpan(1),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['sizes', 'variants'])
            ->withSum([
                'variantSizes as variant_sizes_sum_stock_quantity' => fn (Builder $query): Builder => $query
                    ->where($query->getModel()->getTable() . '.is_active', true)
                    ->whereHas('variant', fn (Builder $variantQuery): Builder => $variantQuery
                        ->where($variantQuery->getModel()->getTable() . '.is_active', true)),
            ], 'stock_quantity')
            ->orderBy('marketplace_products.sort_order')
            ->orderByDesc('marketplace_products.created_at')
            ->orderByDesc('marketplace_products.id');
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

    private static function formatSkuForTable(string $sku): string
    {
        $normalizedSku = preg_replace('/[^A-Za-z0-9]/', '', $sku) ?? '';

        return strlen($normalizedSku) > 8
            ? substr($normalizedSku, 0, 8) . '...'
            : $normalizedSku;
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

    /** @param array<int, string> $sizes */
    private static function normalizeSelectedSizes(array $sizes): array
    {
        $sizes = array_values(array_unique(array_filter($sizes, static fn (mixed $size): bool => is_string($size) && $size !== '')));

        return in_array('ALL_SIZE', $sizes, true)
            ? ['ALL_SIZE']
            : $sizes;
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

    private static function stockActionBadge(int $stock): string
    {
        return number_format($stock, 0, ',', '.');
    }

    private static function stockActionBadgeColor(int $stock): string
    {
        return $stock === 0 ? 'info' : 'gray';
    }

    private static function variantStockActionBadge(MarketplaceProduct $record): ?string
    {
        if ($record->variants->where('is_active', true)->isEmpty()) {
            return null;
        }

        return static::stockActionBadge((int) $record->variant_sizes_sum_stock_quantity);
    }

    private static function variantStockActionBadgeColor(MarketplaceProduct $record): string
    {
        if ($record->variants->where('is_active', true)->isEmpty()) {
            return 'gray';
        }

        return static::stockActionBadgeColor((int) $record->variant_sizes_sum_stock_quantity);
    }

    private static function variantStockColumnState(MarketplaceProduct $record): string
    {
        if ($record->variants->where('is_active', true)->isEmpty()) {
            return 'Tidak ada varian';
        }

        $stock = (int) $record->variant_sizes_sum_stock_quantity;

        return $stock === 0 ? 'Stok habis' : static::stockActionBadge($stock);
    }

    private static function variantStockColumnColor(MarketplaceProduct $record): ?string
    {
        if ($record->variants->where('is_active', true)->isEmpty()) {
            return 'gray';
        }

        return (int) $record->variant_sizes_sum_stock_quantity === 0 ? 'info' : null;
    }

    private static function availableStockQuantity(MarketplaceProduct $record): int
    {
        $activeSizes = $record->sizes->where('is_active', true);

        if ($activeSizes->isNotEmpty()) {
            return (int) $activeSizes->sum('stock_quantity');
        }

        if ($record->variants->where('is_active', true)->isNotEmpty()) {
            return (int) $record->variant_sizes_sum_stock_quantity;
        }

        return (int) $record->stock_quantity;
    }

    private static function canUpdateStock(MarketplaceProduct $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $record->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission('marketplace.product.stock_update'));
    }

    private static function canUpdateBaseStock(MarketplaceProduct $record): bool
    {
        return static::canUpdateStock($record)
            && $record->sizes->where('is_active', true)->isEmpty()
            && $record->variants->where('is_active', true)->isEmpty();
    }
}
