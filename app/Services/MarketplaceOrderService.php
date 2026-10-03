<?php

namespace App\Services;

use App\Models\MarketplaceOrder;
use App\Models\Tenant;
use App\Support\TenantTimezone;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final class MarketplaceOrderService
{
    public function nextNumber(string $tenantId, ?string $timezone = null): string
    {
        $timezone ??= TenantTimezone::DEFAULT;
        $prefix = $this->tenantPrefix($tenantId);

        do {
            $number = $prefix . '-' . CarbonImmutable::now($timezone)->format('Ymd') . '-' . Str::upper(Str::random(8));
        } while (MarketplaceOrder::query()->where('tenant_id', $tenantId)->where('order_number', $number)->exists());

        return $number;
    }

    private function tenantPrefix(string $tenantId): string
    {
        $tenantName = trim((string) Tenant::query()->whereKey($tenantId)->value('name'));

        return filled($tenantName)
            ? Str::upper(Str::substr($tenantName, 0, 1))
            : 'S';
    }
}
