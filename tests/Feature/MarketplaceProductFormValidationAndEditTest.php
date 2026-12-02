<?php

use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use App\Filament\App\Resources\MarketplaceProducts\Pages\CreateMarketplaceProduct;
use App\Filament\App\Resources\MarketplaceProducts\Pages\EditMarketplaceProduct;
use App\Filament\App\Resources\MarketplaceProducts\RelationManagers\MarketplaceProductVariantsRelationManager;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceOrderItem;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductSize;
use App\Models\MarketplaceProductVariant;
use App\Models\MarketplaceProductVariantSize;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(
        Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'),
    );
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('money formatting never collapses thousands-formatted values into hundreds', function (): void {
    expect(MarketplaceProductResource::formatMoneyValue('185000.00'))->toBe('185.000')
        ->and(MarketplaceProductResource::formatMoneyValue('185.000'))->toBe('185.000')
        ->and(MarketplaceProductResource::formatMoneyValue('1.850.000'))->toBe('1.850.000')
        ->and(MarketplaceProductResource::formatMoneyValue('1850000.00'))->toBe('1.850.000')
        ->and(MarketplaceProductResource::formatMoneyValue(0))->toBe('0')
        ->and(MarketplaceProductResource::formatMoneyValue(null))->toBeNull()
        ->and(MarketplaceProductResource::formatMoneyValue(''))->toBeNull();
});

test('edit product hydrates price, legacy sku, inactive category, sizes, and variants cleanly', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->put('marketplace-products/jersey.webp', 'fake-image');
    Storage::disk('s3')->put('marketplace-product-variants/home.webp', 'fake-image');

    $inactiveCategory = MarketplaceCategory::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => ['id' => 'Jersey Lama', 'en' => 'Old Jersey'],
        'is_active' => false,
    ]);

    $product = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_category_id' => $inactiveCategory->id,
        'name' => ['id' => 'Jersey Home SSB TopSkor 2026', 'en' => 'Jersey Home SSB TopSkor 2026'],
        'sku' => 'SKU-JERSEY-HOME-SSB-TOPSKOR-2026-71IYHOADGAHZ',
        'price' => 185000,
        'image_path' => 'marketplace-products/jersey.webp',
        'image_paths' => ['marketplace-products/jersey.webp'],
        'is_active' => true,
    ]);

    $sizeM = MarketplaceProductSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $product->id,
        'size' => 'M',
        'price' => 210000,
        'stock_quantity' => 5,
    ]);
    $sizeL = MarketplaceProductSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $product->id,
        'size' => 'L',
        'price' => null,
        'stock_quantity' => 3,
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(EditMarketplaceProduct::class, ['record' => $product->id])
        ->assertFormSet([
            'marketplace_category_id' => $inactiveCategory->id,
            'sku' => 'SKU-JERSEY-HOME-SSB-TOPSKOR-2026-71IYHOADGAHZ',
            'price' => '185.000',
            'size_selection' => ['M', 'L'],
        ]);

    $sizesState = $component->get('data.sizes');
    expect($sizesState["record-{$sizeM->id}"]['price'])->toBe('210.000')
        ->and($sizesState["record-{$sizeL->id}"]['price'])->toBeNull();

    // Toggling an extra size preserves existing UUID keys, IDs, and prices.
    $component
        ->set('data.size_selection', ['M', 'L', 'XL'])
        ->fillForm(['price' => '1.850.000'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $product->fresh()->price)->toBe(1850000.0)
        ->and($sizeM->fresh())->not->toBeNull()
        ->and((float) $sizeM->fresh()->getRawOriginal('price'))->toBe(210000.0)
        ->and($sizeL->fresh())->not->toBeNull()
        ->and($sizeL->fresh()->getRawOriginal('price'))->toBeNull()
        ->and(MarketplaceProductSize::query()->where('marketplace_product_id', $product->id)->where('size', 'XL')->exists())->toBeTrue();
});

test('edit product allows saving legacy product without base sizes and supports million prices', function (): void {
    $category = MarketplaceCategory::factory()->create(['tenant_id' => $this->tenant->id]);
    $product = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_category_id' => $category->id,
        'sku' => 'SKU-JERSEY-HOME-SSB-TOPSKOR-2026-71IYHOADGAHZ',
        'price' => 185000,
    ]);

    Livewire::actingAs($this->admin)
        ->test(EditMarketplaceProduct::class, ['record' => $product->id])
        ->assertFormSet(['price' => '185.000'])
        ->fillForm(['price' => '185.000'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $product->fresh()->price)->toBe(185000.0);

    Livewire::actingAs($this->admin)
        ->test(EditMarketplaceProduct::class, ['record' => $product->id])
        ->fillForm(['price' => '2.450.000'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $product->fresh()->price)->toBe(2450000.0);
});

test('edit product prevents deleting a size that already has order history', function (): void {
    $category = MarketplaceCategory::factory()->create(['tenant_id' => $this->tenant->id]);
    $product = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_category_id' => $category->id,
        'price' => 185000,
    ]);
    $orderedSize = MarketplaceProductSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $product->id,
        'size' => 'M',
        'stock_quantity' => 4,
    ]);
    $order = MarketplaceOrder::factory()->create([
        'tenant_id' => $this->tenant->id,
        'buyer_user_id' => $this->admin->id,
    ]);
    MarketplaceOrderItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_order_id' => $order->id,
        'marketplace_product_id' => $product->id,
        'marketplace_product_size_id' => $orderedSize->id,
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(EditMarketplaceProduct::class, ['record' => $product->id])
        ->set('data.size_selection', ['L'])
        ->assertNotified('Ukuran tidak dapat dihapus');

    expect($component->get('data.size_selection'))->toContain('M', 'L');

    $component->call('save')->assertHasNoFormErrors();

    expect($orderedSize->fresh())->not->toBeNull();
});

test('product create and edit validate required, price, sku, sort order, and variant fields', function (): void {
    $category = MarketplaceCategory::factory()->create(['tenant_id' => $this->tenant->id]);
    $existing = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_category_id' => $category->id,
        'sku' => 'SKU-PRODUK-SAMA-66111111',
    ]);

    Livewire::actingAs($this->admin)
        ->test(CreateMarketplaceProduct::class)
        ->fillForm([
            'marketplace_category_id' => null,
            'sort_order' => -1,
            'name_id' => '   ',
            'sku' => 'INVALID',
            'price' => 'abc',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'marketplace_category_id' => 'required',
            'sort_order' => 'min',
            'name_id' => 'required',
            'sku' => 'regex',
            'price' => 'integer',
            'sizes' => 'required',
        ])
        ->assertSee('Kategori produk wajib dipilih.')
        ->assertSee('Urutan katalog minimal 0.')
        ->assertSee('Nama produk wajib diisi.')
        ->assertSee('Format SKU harus diawali SKU- dan hanya berisi huruf kapital, angka, serta tanda hubung.');

    Livewire::actingAs($this->admin)
        ->test(CreateMarketplaceProduct::class)
        ->fillForm([
            'marketplace_category_id' => $category->id,
            'sort_order' => 1,
            'name_id' => 'A',
            'sku' => $existing->sku,
            'price' => '-5000',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'name_id' => 'min',
            'sku',
            'price' => 'min',
            'sizes' => 'required',
        ])
        ->assertSee('Nama produk minimal 2 karakter.')
        ->assertSee('SKU produk sudah digunakan.')
        ->assertSee('Harga dasar minimal Rp 0.')
        ->assertSee('Pilih minimal satu ukuran pada bagian Pilih ukuran.');
});

test('variant relation manager hydrates legacy image_path and formats size price on edit', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->put('marketplace-product-variants/legacy.webp', 'fake-image');

    $product = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'price' => 185000,
    ]);
    $variant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $product->id,
        'name' => 'Home Jersey',
        'sku' => 'SKU-HOME-JERSEY-66123456',
    ]);
    DB::table('marketplace_product_variants')
        ->where('id', $variant->id)
        ->update([
            'image_path' => 'marketplace-product-variants/legacy.webp',
            'image_paths' => null,
        ]);
    $variantSize = MarketplaceProductVariantSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_variant_id' => $variant->id,
        'size' => 'M',
        'price' => 195000,
        'stock_quantity' => 7,
    ]);

    $editPage = Livewire::actingAs($this->admin)
        ->test(EditMarketplaceProduct::class, ['record' => $product->id]);
    $variantsState = $editPage->get('data.variants');
    $variantKey = "record-{$variant->id}";
    $variantSizeKey = "record-{$variantSize->id}";

    expect($variantsState[$variantKey]['name'])->toBe('Home Jersey')
        ->and($variantsState[$variantKey]['size_selection'])->toBe(['M'])
        ->and($variantsState[$variantKey]['sizes'][$variantSizeKey]['price'])->toBe('195.000')
        ->and(array_values($variantsState[$variantKey]['image_paths']))->toBe(['marketplace-product-variants/legacy.webp']);

    Livewire::actingAs($this->admin)
        ->test(MarketplaceProductVariantsRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass' => EditMarketplaceProduct::class,
        ])
        ->mountAction(TestAction::make('edit')->table($variant))
        ->assertActionDataSet([
            'name' => 'Home Jersey',
            'sku' => 'SKU-HOME-JERSEY-66123456',
            'image_paths' => ['marketplace-product-variants/legacy.webp'],
            'size_selection' => ['M'],
        ])
        ->fillForm([
            'name' => '  Home Jersey 2026  ',
            'sizes' => [
                "record-{$variantSize->id}" => [
                    'id' => $variantSize->id,
                    'size' => 'M',
                    'price' => '1.250.000',
                    'stock_quantity' => 12,
                    'is_active' => true,
                ],
            ],
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($variant->fresh()->name)->toBe('Home Jersey 2026')
        ->and((float) $variantSize->fresh()->getRawOriginal('price'))->toBe(1250000.0)
        ->and($variantSize->fresh()->stock_quantity)->toBe(12);
});
