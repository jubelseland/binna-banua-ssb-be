<?php

namespace App\Services;

use App\Models\MarketplaceOrder;
use Illuminate\Support\Str;

final class MarketplaceOrderService
{
    public function nextNumber(string $tenantId): string
    {
        do {
            $number = 'SSB-' . now()->format('Ymd') . '-' . Str::upper(Str::random(8));
        } while (MarketplaceOrder::query()->where('tenant_id', $tenantId)->where('order_number', $number)->exists());

        return $number;
    }
}
