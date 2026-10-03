<?php

use App\Models\Tenant;
use App\Services\MarketplaceOrderService;

test('marketplace order number starts with the first letter of the academy name', function (): void {
    $tenant = Tenant::factory()->create(['name' => ' Akademi Bina Banua ']);

    $number = app(MarketplaceOrderService::class)->nextNumber((string) $tenant->id, 'Asia/Jakarta');

    expect($number)->toMatch('/^A-\d{8}-[A-Z0-9]{8}$/');
});

test('marketplace order number falls back to S when the academy name is empty', function (): void {
    $tenant = Tenant::factory()->create(['name' => '']);

    $number = app(MarketplaceOrderService::class)->nextNumber((string) $tenant->id, 'Asia/Jakarta');

    expect($number)->toMatch('/^S-\d{8}-[A-Z0-9]{8}$/');
});
