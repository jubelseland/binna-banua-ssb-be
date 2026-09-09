<?php

use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use App\Models\Tenant;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;

test('variant form pre-fills a product-based unique sku', function (): void {
    $product = MarketplaceProduct::factory()->create(['name' => 'Jersey Latihan']);
    $sku = collect(MarketplaceProductResource::variantFormComponents())
        ->first(fn (object $component): bool => $component->getName() === 'sku');

    expect($sku)->not->toBeNull()
        ->and($sku->getDefaultState())->toMatch('/^SKU-PRODUCT-[A-Z0-9]{12}$/')
        ->and(collect(MarketplaceProductResource::variantFormComponents($product->name_id))
            ->first(fn (object $component): bool => $component->getName() === 'sku')
            ?->getDefaultState())
        ->toMatch('/^SKU-JERSEY-LATIHAN-[A-Z0-9]{12}$/');

    $sizes = collect(MarketplaceProductResource::variantFormComponents())
        ->first(fn (object $component): bool => $component->getName() === 'size_selection');

    expect($sizes)->toBeInstanceOf(CheckboxList::class)
        ->and($sizes->getOptions())->toHaveKey('M')
        ->and(collect(MarketplaceProductResource::variantFormComponents())->first(fn (object $component): bool => $component->getName() === 'sizes'))->toBeInstanceOf(Repeater::class);
});

test('variant automatically gets a unique sku when it is created without one', function (): void {
    $tenant = Tenant::factory()->create();
    $product = MarketplaceProduct::factory()->create(['tenant_id' => $tenant->id]);

    $firstVariant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $tenant->id,
        'marketplace_product_id' => $product->id,
        'sku' => null,
    ]);
    $secondVariant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $tenant->id,
        'marketplace_product_id' => $product->id,
        'name' => 'Away Jersey',
        'sku' => null,
    ]);

    expect($firstVariant->sku)->toMatch('/^SKU-DEVELOPMENT-JERSEY-[A-Z0-9]{12}$/')
        ->and($secondVariant->sku)->toMatch('/^SKU-DEVELOPMENT-JERSEY-[A-Z0-9]{12}$/')
        ->and($firstVariant->sku)->not->toBe($secondVariant->sku)
        ->and(MarketplaceProductVariant::query()->whereNotNull('sku')->count())->toBe(2);
});

test('size pricing falls back to the product base price when omitted', function (): void {
    $tenant = Tenant::factory()->create();
    $product = MarketplaceProduct::factory()->create([
        'tenant_id' => $tenant->id,
        'price' => 275000,
    ]);
    $variant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $tenant->id,
        'marketplace_product_id' => $product->id,
        'name' => 'Home Jersey',
    ]);

    $size = $variant->sizes()->create([
        'tenant_id' => $tenant->id,
        'size' => 'M',
        'price' => null,
        'stock_quantity' => 3,
        'is_active' => true,
    ]);

    expect((float) $product->refresh()->price)->toBe(275000.0)
        ->and((float) $size->refresh()->price)->toBe(275000.0);
});
