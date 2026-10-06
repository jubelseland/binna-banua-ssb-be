<?php

use App\Exports\MarketplaceProductExport;
use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use App\Filament\App\Resources\MarketplaceProducts\Pages\ManageMarketplaceProducts;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductSize;
use App\Models\MarketplaceProductVariant;
use App\Models\MarketplaceProductVariantSize;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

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

test('marketplace product list provides filters and an export action', function (): void {
    $category = MarketplaceCategory::factory()->create([
        'tenant_id' => $this->tenant->id,
        'code' => 'jersey',
    ]);
    $inside = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_category_id' => $category->id,
        'is_active' => true,
        'created_at' => '2026-09-10 10:00:00',
    ]);
    $outside = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_category_id' => $category->id,
        'is_active' => false,
        'created_at' => '2026-10-10 10:00:00',
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageMarketplaceProducts::class)
        ->assertTableFilterExists('category')
        ->assertTableFilterExists('status')
        ->assertTableFilterExists('stock_availability')
        ->assertTableFilterExists('date_range')
        ->set('tableFilters', [
            'category' => ['value' => $category->id],
            'status' => ['value' => 'active'],
            'stock_availability' => ['value' => 'in_stock'],
            'date_range' => [
                'date_from' => '2026-09-01',
                'date_until' => '2026-09-30',
            ],
        ])
        ->assertCanSeeTableRecords([$inside])
        ->assertCanNotSeeTableRecords([$outside]);

    $this->get(MarketplaceProductResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Export Excel');

    $getExportFilters = new ReflectionMethod(ManageMarketplaceProducts::class, 'getExportFilters');
    $getExportFilters->setAccessible(true);

    expect($getExportFilters->invoke($component->instance()))->toBe([
        'date_range' => [
            'date_from' => '2026-09-01',
            'date_until' => '2026-09-30',
        ],
        'category' => ['value' => $category->id],
        'status' => ['value' => 'active'],
        'stock_availability' => ['value' => 'in_stock'],
    ]);
});

test('marketplace product export applies the selected filters', function (): void {
    $category = MarketplaceCategory::factory()->create([
        'tenant_id' => $this->tenant->id,
        'code' => 'jersey',
    ]);
    $inside = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_category_id' => $category->id,
        'is_active' => true,
        'name' => ['id' => 'Produk Dalam Filter', 'en' => 'Filtered Product'],
        'stock_quantity' => 4,
        'created_at' => '2026-09-10 10:00:00',
    ]);
    MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_category_id' => $category->id,
        'is_active' => false,
        'created_at' => '2026-10-10 10:00:00',
    ]);

    Excel::fake();

    $this->get(route('marketplace-products.export', [
        'filters' => [
            'category' => ['value' => $category->id],
            'status' => ['value' => 'active'],
            'stock_availability' => ['value' => 'in_stock'],
            'date_range' => [
                'date_from' => '2026-09-01',
                'date_until' => '2026-09-30',
            ],
        ],
    ]))->assertOk();

    Excel::assertDownloaded('data-produk.xlsx', function (MarketplaceProductExport $export) use ($inside): bool {
        $rows = $export->collection();

        return $rows instanceof Collection
            && $rows->count() === 1
            && $rows->first()[0] === $inside->name_id;
    });
});

test('marketplace products can be searched by product name or SKU and filtered by stock availability', function (): void {
    $available = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => ['id' => 'Jersey Tersedia', 'en' => 'Available Jersey'],
        'sku' => 'SKU-AVAILABLE-123456789012',
        'stock_quantity' => 5,
    ]);
    $empty = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => ['id' => 'Jersey Habis', 'en' => 'Sold Out Jersey'],
        'sku' => 'SKU-EMPTY-123456789012',
        'stock_quantity' => 0,
    ]);
    $sizeAvailable = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'stock_quantity' => 0,
    ]);
    MarketplaceProductSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $sizeAvailable->id,
        'stock_quantity' => 2,
    ]);
    $variantAvailable = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'stock_quantity' => 0,
    ]);
    $variant = MarketplaceProductVariant::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $variantAvailable->id,
        'is_active' => true,
    ]);
    MarketplaceProductVariantSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_variant_id' => $variant->id,
        'stock_quantity' => 3,
    ]);
    $sizeEmpty = MarketplaceProduct::factory()->create([
        'tenant_id' => $this->tenant->id,
        'stock_quantity' => 10,
    ]);
    MarketplaceProductSize::factory()->create([
        'tenant_id' => $this->tenant->id,
        'marketplace_product_id' => $sizeEmpty->id,
        'stock_quantity' => 0,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManageMarketplaceProducts::class)
        ->searchTable('SKU-AVAILABLE')
        ->assertCanSeeTableRecords([$available])
        ->assertCanNotSeeTableRecords([$empty])
        ->searchTable(null)
        ->searchTable('Jersey Tersedia')
        ->assertCanSeeTableRecords([$available])
        ->assertCanNotSeeTableRecords([$empty])
        ->searchTable(null)
        ->filterTable('stock_availability', 'in_stock')
        ->assertCanSeeTableRecords([$available, $sizeAvailable, $variantAvailable])
        ->assertCanNotSeeTableRecords([$empty, $sizeEmpty])
        ->filterTable('stock_availability', 'out_of_stock')
        ->assertCanSeeTableRecords([$empty, $sizeEmpty])
        ->assertCanNotSeeTableRecords([$available, $sizeAvailable, $variantAvailable]);
});
