<?php

use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use App\Filament\App\Resources\MarketplaceProducts\Pages\EditMarketplaceProduct;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use App\Models\MarketplaceProductVariantSize;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MarketplaceProductService;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(
        Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'),
    );
    $this->actingAs($this->admin);
});

test('stock shortcuts add to existing product and variant stock', function (): void {
    $product = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'stock_quantity' => 4,
    ]);
    $variant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $product->id,
    ]);
    $size = MarketplaceProductVariantSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_variant_id' => $variant->id,
        'stock_quantity' => 3,
    ]);

    $service = app(MarketplaceProductService::class);

    $service->addStock($this->admin, $product, 6);
    $service->addVariantSizeStock($this->admin, $size, 7);

    expect($product->refresh()->stock_quantity)->toBe(10)
        ->and($size->refresh()->stock_quantity)->toBe(10);
});

test('marketplace product list no longer exposes a view page', function (): void {
    expect(MarketplaceProductResource::getPages())->not->toHaveKey('view');
});

test('marketplace product query exposes total variant stock under the table column attribute', function (): void {
    $product = MarketplaceProduct::factory()->create(['tenant_id' => $this->tenant->id]);
    $variant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $product->id,
    ]);
    MarketplaceProductVariantSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_variant_id' => $variant->id,
        'stock_quantity' => 8,
    ]);

    $listedProduct = MarketplaceProductResource::getEloquentQuery()->whereKey($product->id)->firstOrFail();

    expect($listedProduct->variant_sizes_sum_stock_quantity)->toBe(8);
});

test('variant stock shortcut options include the current stock', function (): void {
    $product = MarketplaceProduct::factory()->create(['tenant_id' => $this->tenant->id]);
    $variant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $product->id,
        'name' => 'Jersey Home',
    ]);
    $size = MarketplaceProductVariantSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_variant_id' => $variant->id,
        'size' => 'M',
        'stock_quantity' => 12,
    ]);

    $method = new ReflectionMethod(MarketplaceProductResource::class, 'variantSizeOptions');
    $method->setAccessible(true);

    expect($method->invoke(null, $product))->toMatchArray([
        $size->getKey() => 'Jersey Home - M (Stok: 12)',
    ]);
});

test('edit form fills translated product fields and existing image path', function (): void {
    $product = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => ['id' => 'Jersey Baru', 'en' => 'New Jersey'],
        'description' => ['id' => 'Deskripsi produk', 'en' => 'Product description'],
        'image_path' => 'marketplace-products/existing.webp',
    ]);
    $page = app(EditMarketplaceProduct::class);
    $page->record = $product;
    $method = new ReflectionMethod(EditMarketplaceProduct::class, 'mutateFormDataBeforeFill');
    $method->setAccessible(true);

    $data = $method->invoke($page, $product->attributesToArray());

    expect($data)->toMatchArray([
        'name_id' => 'Jersey Baru',
        'description_id' => 'Deskripsi produk',
        'image_path' => 'marketplace-products/existing.webp',
    ]);
});
