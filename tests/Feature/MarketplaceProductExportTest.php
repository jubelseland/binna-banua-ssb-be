<?php

use App\Exports\MarketplaceProductExport;
use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use App\Filament\App\Resources\MarketplaceProducts\Pages\ManageMarketplaceProducts;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceProduct;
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
        ->assertTableFilterExists('date_range')
        ->set('tableFilters', [
            'category' => ['value' => $category->id],
            'status' => ['value' => 'active'],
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
