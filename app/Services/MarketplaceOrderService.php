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
        $words = preg_split('/\s+/u', $tenantName, -1, PREG_SPLIT_NO_EMPTY);

        if ($words === false || $words === []) {
            return 'S';
        }

        return Str::upper(implode('', array_map(
            fn (string $word): string => Str::substr($word, 0, 1),
            $words,
        )));
    }
}
