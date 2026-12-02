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
use App\Support\ImageStorage;
use App\Support\RichEditorStorage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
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
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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
            Section::make('Informasi produk')
                ->description('Mulai dari identitas produk, kategori, dan informasi yang tampil di katalog.')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            Select::make('marketplace_category_id')
                                ->label('Kategori')
                                ->options(fn (?MarketplaceProduct $record): array => self::categoryOptions(
                                    activeOnly: true,
                                    currentCategoryId: $record?->marketplace_category_id,
                                ))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->validationMessages([
                                    'required' => 'Kategori produk wajib dipilih.',
                                    'in' => 'Kategori produk tidak valid.',
                                ])
                                ->columnSpan(1),
                            TextInput::make('sort_order')
                                ->label('Urutan katalog')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->maxValue(999999)
                                ->default(0)
                                ->required()
                                ->validationMessages([
                                    'required' => 'Urutan katalog wajib diisi.',
                                    'integer' => 'Urutan katalog harus berupa angka bulat.',
                                    'min' => 'Urutan katalog minimal 0.',
                                    'max' => 'Urutan katalog maksimal 999.999.',
                                ])
                                ->helperText('Angka lebih kecil tampil lebih dahulu.')
                                ->columnSpan(1),
                            TextInput::make('name_id')
                                ->label('Nama produk')
                                ->placeholder('Contoh: Jersey Latihan Akademi')
                                ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                                ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                                ->required()
                                ->minLength(2)
                                ->maxLength(200)
                                ->validationMessages([
                                    'required' => 'Nama produk wajib diisi.',
                                    'min' => 'Nama produk minimal 2 karakter.',
                                    'max' => 'Nama produk maksimal 200 karakter.',
                                ])
                                ->columnSpan(1),
                            TextInput::make('sku')
                                ->label('SKU produk utama')
                                ->default(fn (): string => MarketplaceProduct::generateUniqueSku(
                                    tenantId: auth()->user()?->tenant_id,
                                ))
                                ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::normalizeSku($state))
                                ->dehydrateStateUsing(fn (mixed $state): ?string => self::normalizeSku($state))
                                ->required()
                                ->maxLength(100)
                                ->regex('/^SKU-[A-Z0-9]+(?:-[A-Z0-9]+)+$/')
                                ->scopedUnique(
                                    MarketplaceProduct::class,
                                    'sku',
                                    ignoreRecord: true,
                                    modifyQueryUsing: fn (Builder $query): Builder => $query->where('tenant_id', auth()->user()?->tenant_id),
                                )
                                ->validationMessages([
                                    'required' => 'SKU produk utama wajib diisi.',
                                    'max' => 'SKU produk maksimal 100 karakter.',
                                    'regex' => 'Format SKU harus diawali SKU- dan hanya berisi huruf kapital, angka, serta tanda hubung.',
                                    'unique' => 'SKU produk sudah digunakan.',
                                ])
                                ->helperText('SKU dibuat dari nama produk, 2 digit kode Akademi, dan 6 digit acak.')
                                ->columnSpan(1),
                            RichEditorStorage::configure(
                                RichEditor::make('description_id')
                                    ->label('Deskripsi detail produk')
                                    ->placeholder('Jelaskan bahan, ukuran, cara perawatan, dan informasi penting lainnya. Anda juga bisa menambahkan gambar ukuran atau detail produk.')
                                    ->nullable()
                                    ->maxLength(65535)
                                    ->validationMessages([
                                        'max' => 'Deskripsi produk terlalu panjang.',
                                    ])
                                    ->columnSpanFull(),
                                'rich-editor/marketplace-products',
                            )
                                ->columnSpanFull(),
                        ])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
            Section::make('Foto produk')
                ->description('Tambahkan foto dari berbagai sisi sesuai kebutuhan. Jumlah foto tidak dibatasi; foto pertama menjadi foto utama katalog.')
                ->schema([
                    static::galleryUpload(
                        'image_paths',
                        'Galeri foto produk',
                        'marketplace-products',
                        'Opsional. Urutkan foto dengan drag and drop; foto pertama dipakai sebagai thumbnail.',
                    )
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
            Section::make('Harga dan status')
                ->description('Atur harga dasar dan status tampil produk. Harga ukuran atau varian dapat menggantikannya.')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            self::moneyInput('price', 'Harga dasar')
                                ->required()
                                ->validationMessages([
                                    'required' => 'Harga dasar wajib diisi.',
                                    'integer' => 'Harga dasar harus berupa angka bulat.',
                                    'numeric' => 'Harga dasar harus berupa angka.',
                                    'min' => 'Harga dasar minimal Rp 0.',
                                    'max' => 'Harga dasar melebihi batas maksimal.',
                                ])
                                ->helperText('Dipakai jika harga ukuran atau varian tidak diisi.')
                                ->columnSpan(1),
                            Toggle::make('is_active')
                                ->label('Status aktif')
                                ->default(true)
                                ->columnSpan(1),
                        ])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
            Section::make('Ukuran dan stok produk utama')
                ->description('Pilih ukuran yang tersedia. Gunakan All Size jika produk tidak membedakan ukuran.')
                ->schema(static::productSizeFormComponents())
                ->columnSpanFull(),
            Section::make('Varian produk')
                ->description('Tambahkan varian hanya bila produk punya pilihan berbeda, misalnya Home/Away atau warna tertentu. Foto, ukuran, dan stok tiap varian dapat diatur sendiri.')
                ->schema([
                    Repeater::make('variants')
                        ->relationship()
                        ->defaultItems(0)
                        ->schema(fn (Get $get): array => self::variantFormComponents(
                            $get->string('../name_id', true),
                            auth()->user()?->tenant_id,
                        ))
                        ->mutateRelationshipDataBeforeFillUsing(function (array $data): array {
                            $imagePaths = $data['image_paths'] ?? [];

                            if (! is_array($imagePaths) || $imagePaths === []) {
                                $imagePaths = array_values(array_filter([$data['image_path'] ?? null]));
                            }

                            return [
                                ...$data,
                                'image_paths' => $imagePaths,
                            ];
                        })
                        ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                            $user = auth()->user();
                            $tenantId = $user instanceof User ? $user->getAttribute('tenant_id') : null;

                            abort_unless(is_string($tenantId) && $tenantId !== '', 403);

                            return [...$data, 'tenant_id' => $tenantId];
                        })
                        ->deleteAction(fn (Action $action): Action => $action->hidden(function (array $arguments, Repeater $component): bool {
                            $record = $component->getCachedExistingRecords()->get($arguments['item'] ?? null);

                            return $record instanceof MarketplaceProductVariant && $record->hasOrderItems();
                        }))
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
    private static function categoryOptions(bool $activeOnly = true, ?string $currentCategoryId = null): array
    {
        $user = auth()->user();
        $tenantId = $user instanceof User ? $user->getAttribute('tenant_id') : null;

        return MarketplaceCategory::query()
            ->where('tenant_id', $tenantId)
            ->when(
                $activeOnly,
                fn (Builder $query): Builder => $query->where(function (Builder $categoryQuery) use ($currentCategoryId): void {
                    $categoryQuery->where('is_active', true);

                    if (filled($currentCategoryId)) {
                        $categoryQuery->orWhereKey($currentCategoryId);
                    }
                }),
            )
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
     * @param  Builder<MarketplaceProduct>  $query
     * @return Builder<MarketplaceProduct>
     */
    public static function applyStockAvailabilityFilter(Builder $query, ?string $availability): Builder
    {
        if (! in_array($availability, ['in_stock', 'out_of_stock'], true)) {
            return $query;
        }

        $hasStock = fn (Builder $stockQuery): Builder => $stockQuery
            ->where(function (Builder $stockQuery): void {
                $stockQuery
                    ->whereHas('sizes', fn (Builder $sizeQuery): Builder => $sizeQuery
                        ->where('is_active', true)
                        ->where('stock_quantity', '>', 0))
                    ->orWhere(function (Builder $variantStockQuery): void {
                        $variantStockQuery
                            ->whereDoesntHave('sizes', fn (Builder $sizeQuery): Builder => $sizeQuery->where('is_active', true))
                            ->whereHas('variants', fn (Builder $variantQuery): Builder => $variantQuery
                                ->where('is_active', true)
                                ->whereHas('sizes', fn (Builder $sizeQuery): Builder => $sizeQuery
                                    ->where('is_active', true)
                                    ->where('stock_quantity', '>', 0)));
                    })
                    ->orWhere(function (Builder $baseStockQuery): void {
                        $baseStockQuery
                            ->whereDoesntHave('sizes', fn (Builder $sizeQuery): Builder => $sizeQuery->where('is_active', true))
                            ->whereDoesntHave('variants', fn (Builder $variantQuery): Builder => $variantQuery->where('is_active', true))
                            ->where('stock_quantity', '>', 0);
                    });
            });

        if ($availability === 'in_stock') {
            return $hasStock($query);
        }

        return $query->whereNot($hasStock);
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
                    ->state(fn (MarketplaceProduct $record): ?string => $record->name_id)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(function (Builder $searchQuery) use ($search): void {
                        $searchQuery
                            ->where('marketplace_products.name->id', 'like', "%{$search}%")
                            ->orWhere('marketplace_products.name->en', 'like', "%{$search}%")
                            ->orWhere('marketplace_products.sku', 'like', "%{$search}%")
                            ->orWhereHas('variants', fn (Builder $variantQuery): Builder => $variantQuery->where('sku', 'like', "%{$search}%"));
                    })),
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
                TextColumn::make('deletion_status')
                    ->label('Keterangan')
                    ->state(fn (MarketplaceProduct $record): ?string => $record->hasOrderItems()
                        ? 'Ada riwayat pembelian (' . number_format((int) $record->order_items_count, 0, ',', '.') . ')'
                        : null)
                    ->badge()
                    ->color('warning')
                    ->tooltip(fn (MarketplaceProduct $record): ?string => $record->hasOrderItems()
                        ? $record->deletionRestrictionMessage()
                        : null)
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('stock_availability')
                    ->label('Ketersediaan stok')
                    ->options([
                        'in_stock' => 'Masih tersedia',
                        'out_of_stock' => 'Stok habis',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => static::applyStockAvailabilityFilter($query, $data['value'] ?? null)),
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
                Action::make('addStock')
                    ->label('Tambah Stok')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->iconButton()
                    ->tooltip('Tambah stok dasar atau stok varian')
                    ->badge(fn (MarketplaceProduct $record): ?string => static::stockActionBadgeForRecord($record))
                    ->badgeColor(fn (MarketplaceProduct $record): string => static::stockActionBadgeColorForRecord($record))
                    ->schema(fn (MarketplaceProduct $record): array => [
                        Select::make('stock_type')
                            ->label('Jenis stok')
                            ->options(static::stockTypeOptions($record))
                            ->default(array_key_first(static::stockTypeOptions($record)))
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state !== 'variant') {
                                    $set('variant_size_id', null);
                                }

                                if ($state !== 'base') {
                                    $set('product_size_id', null);
                                }
                            })
                            ->required(),
                        Select::make('product_size_id')
                            ->label('Ukuran dasar')
                            ->options(static::productSizeOptions($record))
                            ->default(static::defaultProductSizeId($record))
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('stock_type') === 'base'
                                && static::hasActiveProductSizes($record))
                            ->required(fn (Get $get): bool => $get('stock_type') === 'base'
                                && static::hasActiveProductSizes($record))
                            ->dehydrated(fn (Get $get): bool => $get('stock_type') === 'base'
                                && static::hasActiveProductSizes($record)),
                        Select::make('variant_size_id')
                            ->label('Varian dan ukuran')
                            ->options(static::variantSizeOptions($record))
                            ->searchable()
                            ->preload()
                            ->live()
                            ->visible(fn (Get $get): bool => $get('stock_type') === 'variant')
                            ->required(fn (Get $get): bool => $get('stock_type') === 'variant')
                            ->dehydrated(fn (Get $get): bool => $get('stock_type') === 'variant'),
                        Placeholder::make('current_stock')
                            ->label('Stok saat ini')
                            ->content(function (Get $get) use ($record): string {
                                if ($get('stock_type') === 'variant') {
                                    return static::variantSizeStockLabel($record, $get('variant_size_id'));
                                }

                                if (static::hasActiveProductSizes($record)) {
                                    return static::productSizeStockLabel($record, $get('product_size_id'));
                                }

                                return number_format((int) $record->stock_quantity, 0, ',', '.') . ' pcs';
                            }),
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

                        $quantity = (int) $data['stock_quantity'];

                        if (($data['stock_type'] ?? null) === 'base') {
                            if (static::hasActiveProductSizes($record)) {
                                $productSize = MarketplaceProductSize::query()
                                    ->where('tenant_id', $user->tenant_id)
                                    ->where('marketplace_product_id', $record->getKey())
                                    ->where('is_active', true)
                                    ->whereKey($data['product_size_id'] ?? null)
                                    ->first();

                                abort_unless($productSize instanceof MarketplaceProductSize, 404);
                                app(MarketplaceProductService::class)->addProductSizeStock($user, $productSize, $quantity);
                                Notification::make()->success()->title('Stok ukuran dasar berhasil ditambahkan')->send();

                                return;
                            }

                            app(MarketplaceProductService::class)->addStock($user, $record, $quantity);
                            Notification::make()->success()->title('Stok dasar berhasil ditambahkan')->send();

                            return;
                        }

                        abort_unless(($data['stock_type'] ?? null) === 'variant', 422, 'Jenis stok tidak valid.');
                        $variantSize = MarketplaceProductVariantSize::query()
                            ->where('tenant_id', $user->tenant_id)
                            ->whereKey($data['variant_size_id'] ?? null)
                            ->whereHas('variant', fn (Builder $query): Builder => $query->where('marketplace_product_id', $record->getKey()))
                            ->first();

                        abort_unless($variantSize instanceof MarketplaceProductVariantSize, 404);
                        app(MarketplaceProductService::class)->addVariantSizeStock($user, $variantSize, $quantity);
                        Notification::make()->success()->title('Stok varian berhasil ditambahkan')->send();
                    })
                    ->visible(fn (MarketplaceProduct $record): bool => static::canUpdateStock($record)),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip(fn (MarketplaceProduct $record): string => $record->hasOrderItems()
                        ? $record->deletionRestrictionMessage()
                        : 'Hapus produk')
                    ->disabled(fn (MarketplaceProduct $record): bool => $record->hasOrderItems())
                    ->visible(fn (MarketplaceProduct $record): bool => static::canDelete($record))
                    ->before(function (MarketplaceProduct $record, DeleteAction $action): void {
                        if (! $record->hasOrderItems()) {
                            return;
                        }

                        Notification::make()
                            ->warning()
                            ->title('Produk tidak dapat dihapus')
                            ->body($record->deletionRestrictionMessage())
                            ->send();

                        $action->halt();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('activateProducts')
                        ->label('Aktifkan produk')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->action(function (Collection $records): void {
                            $ids = $records->pluck('id')->filter()->values()->all();
                            MarketplaceProduct::query()
                                ->whereKey($ids)
                                ->where('tenant_id', auth()->user()?->tenant_id)
                                ->update(['is_active' => true]);
                            Notification::make()->success()->title(count($ids) . ' produk terpilih diaktifkan')->send();
                        })
                        ->visible(fn (): bool => static::canCreate()),
                    BulkAction::make('deactivateProducts')
                        ->label('Nonaktifkan produk')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->action(function (Collection $records): void {
                            $ids = $records->pluck('id')->filter()->values()->all();
                            MarketplaceProduct::query()
                                ->whereKey($ids)
                                ->where('tenant_id', auth()->user()?->tenant_id)
                                ->update(['is_active' => false]);
                            Notification::make()->success()->title(count($ids) . ' produk terpilih dinonaktifkan')->send();
                        })
                        ->visible(fn (): bool => static::canCreate()),
                    BulkAction::make('deleteProducts')
                        ->label('Hapus produk terpilih')
                        ->color('danger')
                        ->icon(Heroicon::OutlinedTrash)
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $blocked = $records->filter(fn (MarketplaceProduct $record): bool => $record->hasOrderItems());
                            $deleted = $records->reject(fn (MarketplaceProduct $record): bool => $record->hasOrderItems());
                            $deleted->each(fn (MarketplaceProduct $record): mixed => $record->delete());

                            if ($deleted->isNotEmpty()) {
                                Notification::make()
                                    ->success()
                                    ->title($deleted->count() . ' produk berhasil dihapus')
                                    ->body($blocked->isNotEmpty() ? $blocked->count() . ' produk dilewati karena memiliki histori pembelian.' : null)
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->warning()
                                ->title('Produk tidak dapat dihapus')
                                ->body('Semua produk terpilih memiliki histori pembelian.')
                                ->send();
                        })
                        ->visible(fn (): bool => static::canDeleteAnyProducts()),
                ]),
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
                    self::syncSelectedSizes($set, $get, $state, MarketplaceProductSize::class);
                })
                ->columnSpanFull(),
            Repeater::make('sizes')
                ->label('Harga dan stok per ukuran')
                ->relationship()
                ->defaultItems(0)
                ->addable(false)
                ->deletable(false)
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
                        ->nullable()
                        ->formatStateUsing(function (mixed $state, mixed $record): ?string {
                            if ($record instanceof MarketplaceProductSize) {
                                return self::formatMoneyValue($record->getRawOriginal('price'));
                            }

                            return self::formatMoneyValue($state);
                        })
                        ->helperText('Kosongkan untuk memakai harga dasar.'),
                    TextInput::make('stock_quantity')
                        ->label('Stok ukuran')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(999999)
                        ->default(0)
                        ->required()
                        ->validationMessages([
                            'required' => 'Stok ukuran wajib diisi.',
                            'integer' => 'Stok ukuran harus berupa angka bulat.',
                            'min' => 'Stok ukuran minimal 0.',
                            'max' => 'Stok ukuran maksimal 999.999.',
                        ]),
                    Toggle::make('is_active')
                        ->label('Ukuran aktif')
                        ->default(true),
                ])
                ->columns(2)
                ->columnSpanFull()
                ->minItems(fn (Get $get, ?MarketplaceProduct $record): int => self::requiresBaseProductSizes($get, $record) ? 1 : 0)
                ->required(fn (Get $get, ?MarketplaceProduct $record): bool => self::requiresBaseProductSizes($get, $record))
                ->validationMessages([
                    'required' => 'Pilih minimal satu ukuran pada bagian Pilih ukuran.',
                    'min' => 'Pilih minimal satu ukuran pada bagian Pilih ukuran.',
                ])
                ->itemLabel(fn (array $state): string => $state['size'] ?? 'Ukuran baru'),
        ];
    }

    /** @return array<int, Component> */
    public static function variantFormComponents(?string $productName = null, ?string $tenantId = null): array
    {
        return [
            TextInput::make('name')
                ->label('Nama varian')
                ->placeholder('Contoh: Home Jersey')
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                ->required()
                ->minLength(2)
                ->maxLength(100)
                ->validationMessages([
                    'required' => 'Nama varian wajib diisi.',
                    'min' => 'Nama varian minimal 2 karakter.',
                    'max' => 'Nama varian maksimal 100 karakter.',
                ])
                ->columnSpan(1),
            TextInput::make('sku')
                ->label('SKU')
                ->default(fn (): string => MarketplaceProductVariant::generateUniqueSku($productName, $tenantId))
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::normalizeSku($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => self::normalizeSku($state))
                ->required()
                ->maxLength(100)
                ->regex('/^SKU-[A-Z0-9]+(?:-[A-Z0-9]+)+$/')
                ->distinct()
                ->unique(table: MarketplaceProductVariant::class, column: 'sku', ignoreRecord: true)
                ->validationMessages([
                    'required' => 'SKU varian wajib diisi.',
                    'max' => 'SKU varian maksimal 100 karakter.',
                    'regex' => 'Format SKU varian harus diawali SKU- dan hanya berisi huruf kapital, angka, serta tanda hubung.',
                    'distinct' => 'SKU varian tidak boleh sama dalam satu produk.',
                    'unique' => 'SKU varian sudah digunakan.',
                ])
                ->placeholder('Contoh: SKU-JERSEY-LATIHAN-66123456')
                ->helperText('SKU dibuat dari nama produk, 2 digit kode Akademi, dan 6 digit acak.')
                ->columnSpan(1),
            static::galleryUpload(
                'image_paths',
                'Galeri foto varian',
                'marketplace-product-variants',
                'Opsional. Tambahkan foto depan, belakang, samping, atau sudut lain sesuai kebutuhan.',
            )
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
                    self::syncSelectedSizes($set, $get, $state, MarketplaceProductVariantSize::class);
                })
                ->columnSpanFull(),
            Repeater::make('sizes')
                ->label('Harga dan stok per ukuran')
                ->relationship()
                ->defaultItems(0)
                ->addable(false)
                ->deletable(false)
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
                        ->nullable()
                        ->formatStateUsing(function (mixed $state, mixed $record): ?string {
                            if ($record instanceof MarketplaceProductVariantSize) {
                                return self::formatMoneyValue($record->getRawOriginal('price'));
                            }

                            return self::formatMoneyValue($state);
                        })
                        ->helperText('Kosongkan untuk memakai harga dasar.'),
                    TextInput::make('stock_quantity')
                        ->label('Stok ukuran')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(999999)
                        ->default(0)
                        ->required()
                        ->validationMessages([
                            'required' => 'Stok ukuran wajib diisi.',
                            'integer' => 'Stok ukuran harus berupa angka bulat.',
                            'min' => 'Stok ukuran minimal 0.',
                            'max' => 'Stok ukuran maksimal 999.999.',
                        ]),
                    Toggle::make('is_active')
                        ->label('Ukuran aktif')
                        ->default(true),
                ])
                ->columns(2)
                ->columnSpanFull()
                ->minItems(1)
                ->required()
                ->validationMessages([
                    'required' => 'Pilih minimal satu ukuran untuk varian ini.',
                    'min' => 'Pilih minimal satu ukuran untuk varian ini.',
                ])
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
            ->with([
                'category:id,name',
                'sizes:id,marketplace_product_id,size,price,stock_quantity,is_active',
                'variants:id,marketplace_product_id,name,sku,image_path,image_paths,is_active',
            ])
            ->withCount('orderItems')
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

    private static function galleryUpload(string $name, string $label, string $directory, string $helperText): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->nullable()
            ->image()
            ->multiple()
            ->appendFiles()
            ->reorderable()
            ->openable()
            ->previewable(false)
            ->disk('s3')
            ->visibility('public')
            ->maxSize(ImageStorage::MAX_SIZE_KB)
            ->acceptedFileTypes(ImageStorage::acceptedMimeTypes())
            ->validationMessages([
                'image' => 'File galeri harus berupa gambar.',
                'max' => 'Ukuran setiap foto maksimal 5 MB.',
                'mimetypes' => 'Format foto harus JPG, JPEG, PNG, GIF, atau WEBP.',
            ])
            ->helperText($helperText . ' ' . ImageStorage::uploadHelperText())
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => ImageStorage::storeWithVisibility($file, $directory, 'public'))
            ->dehydrateStateUsing(fn (mixed $state): array => static::guardImagePaths($state, $directory));
    }

    /** @return array<int, string> */
    private static function guardImagePaths(mixed $state, string $directory): array
    {
        $paths = is_array($state) ? $state : (filled($state) ? [$state] : []);

        return array_values(array_filter(array_map(function (mixed $path) use ($directory): ?string {
            if (! is_string($path) || blank($path)) {
                return null;
            }

            ImageStorage::assertManagedPath($path, $directory);

            return $path;
        }, $paths)));
    }

    public static function primaryImagePath(mixed $imagePaths): ?string
    {
        if (! is_array($imagePaths)) {
            return filled($imagePaths) && is_string($imagePaths) ? $imagePaths : null;
        }

        $primaryPath = $imagePaths[0] ?? null;

        return is_string($primaryPath) && filled($primaryPath) ? $primaryPath : null;
    }

    private static function moneyInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('Rp')
            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
            ->formatStateUsing(fn (mixed $state): ?string => self::formatMoneyValue($state))
            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::parseMoneyForValidation($state))
            ->dehydrateStateUsing(fn (mixed $state): ?string => self::dehydrateMoneyValue($state))
            ->inputMode('numeric')
            ->rule('integer')
            ->minValue(0)
            ->maxValue(999999999999)
            ->validationMessages([
                'integer' => 'Nominal harga harus berupa angka bulat.',
                'numeric' => 'Nominal harga harus berupa angka.',
                'min' => 'Nominal harga minimal Rp 0.',
                'max' => 'Nominal harga melebihi batas maksimal.',
            ]);
    }

    public static function formatMoneyValue(mixed $state): ?string
    {
        $numeric = self::parseNumericMoney($state);

        if ($numeric === null) {
            return null;
        }

        return number_format($numeric, 0, ',', '.');
    }

    private static function parseMoneyForValidation(mixed $state): mixed
    {
        if ($state === null || $state === '') {
            return null;
        }

        $numeric = self::parseNumericMoney($state);

        return $numeric !== null ? (string) $numeric : $state;
    }

    private static function dehydrateMoneyValue(mixed $state): ?string
    {
        $numeric = self::parseNumericMoney($state);

        return $numeric !== null ? (string) $numeric : null;
    }

    private static function parseNumericMoney(mixed $state): ?int
    {
        if ($state === null || $state === '') {
            return null;
        }

        if (is_int($state)) {
            return $state;
        }

        if (is_float($state)) {
            return (int) round($state);
        }

        if (! is_string($state)) {
            return null;
        }

        $trimmed = trim($state);

        if ($trimmed === '') {
            return null;
        }

        // Database decimal(14, 2) values arrive with exactly two decimal digits (e.g. "185000.00").
        if (preg_match('/^-?\d+\.\d{1,2}$/', $trimmed) === 1) {
            return (int) round((float) $trimmed);
        }

        // Indonesian currency formatting uses "." for thousands grouping (e.g. "185.000", "1.850.000").
        if (preg_match('/^-?\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/', $trimmed) === 1) {
            $normalized = str_replace('.', '', $trimmed);
            $normalized = str_replace(',', '.', $normalized);

            return (int) round((float) $normalized);
        }

        if (preg_match('/^-?\d+$/', $trimmed) === 1) {
            return (int) $trimmed;
        }

        return null;
    }

    /**
     * @param  array<int, string>|null  $state
     * @param  class-string<MarketplaceProductSize|MarketplaceProductVariantSize>  $sizeModelClass
     */
    private static function syncSelectedSizes(Set $set, Get $get, ?array $state, string $sizeModelClass): void
    {
        $selectedSizes = self::normalizeSelectedSizes($state ?? []);
        $existingBySize = [];
        $existingIds = [];

        foreach ($get('sizes') ?? [] as $itemKey => $existingSize) {
            if (! is_array($existingSize) || ! is_string($existingSize['size'] ?? null)) {
                continue;
            }

            $existingBySize[$existingSize['size']] = [
                'key' => (string) $itemKey,
                'data' => $existingSize,
            ];

            if (filled($existingSize['id'] ?? null)) {
                $existingIds[] = (string) $existingSize['id'];
            }
        }

        if ($existingIds !== []) {
            $protectedIds = $sizeModelClass::query()
                ->whereKey($existingIds)
                ->whereHas('orderItems')
                ->pluck('id')
                ->map(static fn (mixed $id): string => (string) $id)
                ->all();

            if ($protectedIds !== []) {
                $protectedSizes = [];

                foreach ($existingBySize as $sizeCode => $entry) {
                    if (in_array((string) ($entry['data']['id'] ?? ''), $protectedIds, true)) {
                        $protectedSizes[] = $sizeCode;
                    }
                }

                $missingProtected = array_diff($protectedSizes, $selectedSizes);

                if ($missingProtected !== []) {
                    if (in_array('ALL_SIZE', $selectedSizes, true) && ! in_array('ALL_SIZE', $protectedSizes, true)) {
                        $selectedSizes = array_values(array_diff($selectedSizes, ['ALL_SIZE']));
                    }

                    if (in_array('ALL_SIZE', $protectedSizes, true)) {
                        $selectedSizes = ['ALL_SIZE'];
                    } else {
                        $selectedSizes = array_values(array_unique([...$protectedSizes, ...$selectedSizes]));
                    }

                    Notification::make()
                        ->warning()
                        ->title('Ukuran tidak dapat dihapus')
                        ->body('Ukuran yang sudah memiliki histori pesanan tidak dapat dihapus. Nonaktifkan melalui toggle Ukuran aktif.')
                        ->send();
                }
            }
        }

        $syncedSizes = [];

        foreach ($selectedSizes as $size) {
            if (isset($existingBySize[$size])) {
                $itemKey = $existingBySize[$size]['key'];
                $itemData = $existingBySize[$size]['data'];
                $syncedSizes[$itemKey] = [
                    ...$itemData,
                    'size' => $size,
                    'price' => self::formatMoneyValue($itemData['price'] ?? null),
                    'stock_quantity' => $itemData['stock_quantity'] ?? 0,
                    'is_active' => $itemData['is_active'] ?? true,
                ];
            } else {
                $syncedSizes[(string) Str::uuid()] = [
                    'size' => $size,
                    'price' => null,
                    'stock_quantity' => 0,
                    'is_active' => true,
                ];
            }
        }

        $set('size_selection', $selectedSizes);
        $set('sizes', $syncedSizes);
    }

    private static function requiresBaseProductSizes(Get $get, ?MarketplaceProduct $record): bool
    {
        if (filled($get('variants'))) {
            return false;
        }

        if ($record instanceof MarketplaceProduct && $record->exists) {
            return ! $record->variants()->exists() && $record->sizes()->exists();
        }

        return true;
    }

    private static function trimString(mixed $state): mixed
    {
        return is_string($state) ? trim($state) : $state;
    }

    private static function nullableTrimmedString(mixed $state): ?string
    {
        if (! is_string($state)) {
            return null;
        }

        $trimmed = trim($state);

        return $trimmed !== '' ? $trimmed : null;
    }

    private static function normalizeSku(mixed $state): ?string
    {
        if (! is_string($state)) {
            return null;
        }

        $normalized = strtoupper(trim($state));

        return $normalized !== '' ? $normalized : null;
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

        if (in_array('ALL_SIZE', $sizes, true)) {
            return ['ALL_SIZE'];
        }

        $order = array_flip(array_keys(self::sizeOptions()));

        usort(
            $sizes,
            static fn (string $first, string $second): int => ($order[$first] ?? 999) <=> ($order[$second] ?? 999),
        );

        return $sizes;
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

    /** @return array<string, string> */
    private static function productSizeOptions(MarketplaceProduct $product): array
    {
        return $product->sizes
            ->where('is_active', true)
            ->mapWithKeys(fn (MarketplaceProductSize $size): array => [
                (string) $size->getKey() => $size->size . ' (Stok: ' . number_format((int) $size->stock_quantity, 0, ',', '.') . ')',
            ])
            ->all();
    }

    private static function defaultProductSizeId(MarketplaceProduct $product): ?string
    {
        $options = static::productSizeOptions($product);

        return count($options) === 1 ? (string) array_key_first($options) : null;
    }

    private static function hasActiveProductSizes(MarketplaceProduct $product): bool
    {
        return $product->sizes->where('is_active', true)->isNotEmpty();
    }

    private static function productSizeStockLabel(MarketplaceProduct $product, mixed $productSizeId): string
    {
        if (blank($productSizeId)) {
            return 'Pilih ukuran dasar terlebih dahulu';
        }

        $stock = $product->sizes
            ->firstWhere('id', $productSizeId)
            ?->stock_quantity;

        return $stock === null
            ? 'Stok ukuran dasar tidak ditemukan'
            : number_format((int) $stock, 0, ',', '.') . ' pcs';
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
        return static::canUpdateStock($record);
    }

    /** @return array<string, string> */
    private static function stockTypeOptions(MarketplaceProduct $record): array
    {
        $options = [];

        if (static::canUpdateBaseStock($record)) {
            $options['base'] = 'Stok dasar';
        }

        if ($record->variants->where('is_active', true)->isNotEmpty()) {
            $options['variant'] = 'Stok varian';
        }

        return $options;
    }

    private static function stockActionBadgeForRecord(MarketplaceProduct $record): ?string
    {
        return static::stockActionBadge(
            static::availableStockQuantity($record) + (int) $record->variant_sizes_sum_stock_quantity,
        );
    }

    private static function stockActionBadgeColorForRecord(MarketplaceProduct $record): string
    {
        return static::stockActionBadgeColor(
            static::availableStockQuantity($record) + (int) $record->variant_sizes_sum_stock_quantity,
        );
    }

    private static function canDeleteAnyProducts(): bool
    {
        return static::canCreate();
    }
}
