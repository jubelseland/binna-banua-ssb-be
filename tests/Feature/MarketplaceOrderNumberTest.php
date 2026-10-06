<?php

use App\Models\Tenant;
use App\Services\MarketplaceOrderService;

test('marketplace order number uses the initials of every academy name word', function (string $name, string $prefix): void {
    $tenant = Tenant::factory()->create(['name' => $name]);

    $number = app(MarketplaceOrderService::class)->nextNumber((string) $tenant->id, 'Asia/Jakarta');

    expect($number)->toMatch('/^' . $prefix . '-\d{8}-[A-Z0-9]{8}$/');
})->with([
    [' Akademi Bina Banua ', 'ABB'],
    ['Akademi   Bina Banua Cabang Utama', 'ABBCU'],
]);

test('marketplace order number falls back to S when the academy name is empty', function (): void {
    $tenant = Tenant::factory()->create(['name' => '']);

    $number = app(MarketplaceOrderService::class)->nextNumber((string) $tenant->id, 'Asia/Jakarta');

    expect($number)->toMatch('/^S-\d{8}-[A-Z0-9]{8}$/');
});
