<?php

use App\Models\MarketplaceOrder;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Services\MarketplaceOrderService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('marketplace order number uses TRXID, YYMMDD date, and five uppercase alphanumeric characters', function (): void {
    $tenant = Tenant::factory()->create(['name' => 'Bina Banua']);
    TenantSetting::query()->updateOrCreate(
        ['tenant_id' => $tenant->id],
        ['timezone' => 'Asia/Jakarta'],
    );

    $number = app(MarketplaceOrderService::class)->nextNumber(
        (string) $tenant->id,
        CarbonImmutable::parse('2026-12-28 08:30:00', 'Asia/Jakarta'),
    );

    expect($number)->toMatch('/^TRXID261228[A-Z0-9]{5}$/')
        ->and(strlen($number))->toBe(16);
});

test('marketplace order number converts created timestamp to tenant timezone', function (): void {
    $tenant = Tenant::factory()->create(['name' => 'Bina Banua']);
    TenantSetting::query()->updateOrCreate(
        ['tenant_id' => $tenant->id],
        ['timezone' => 'Asia/Jakarta'],
    );

    $number = app(MarketplaceOrderService::class)->nextNumber(
        (string) $tenant->id,
        CarbonImmutable::parse('2026-12-27 18:30:00', 'UTC'),
    );

    expect($number)->toMatch('/^TRXID261228[A-Z0-9]{5}$/');
});

test('marketplace order number migration converts legacy order numbers and preserves valid ones', function (): void {
    $tenant = Tenant::factory()->create(['name' => 'Bina Banua']);
    $legacyOrder = MarketplaceOrder::factory()->create([
        'tenant_id' => $tenant->id,
        'order_number' => '661234567890',
        'created_at' => '2026-12-28 03:00:00',
    ]);
    $validOrder = MarketplaceOrder::factory()->create([
        'tenant_id' => $tenant->id,
        'order_number' => 'TRXID261228DXY5J',
        'created_at' => '2026-12-28 04:00:00',
    ]);

    $migration = require database_path('migrations/2026_12_03_034639_update_marketplace_orders_order_number_format.php');
    $migration->up();

    expect($legacyOrder->refresh()->order_number)->toMatch('/^TRXID261228[A-Z0-9]{5}$/')
        ->and($validOrder->refresh()->order_number)->toBe('TRXID261228DXY5J');
});
