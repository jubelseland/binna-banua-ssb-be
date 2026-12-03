<?php

namespace App\Services;

use App\Models\MarketplaceOrder;
use App\Models\Tenant;
use App\Support\TenantTimezone;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class MarketplaceOrderService
{
    public const ORDER_NUMBER_PATTERN = '/^TRXID\d{6}[A-Z0-9]{5}$/';

    private const RANDOM_ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public function nextNumber(string $tenantId, CarbonInterface | string | null $createdAt = null): string
    {
        $tenant = filled($tenantId) ? Tenant::query()->with('settings')->find($tenantId) : null;
        $timezone = TenantTimezone::forTenant($tenant);

        if ($createdAt instanceof CarbonInterface) {
            $date = CarbonImmutable::instance($createdAt)->setTimezone($timezone);
        } elseif (is_string($createdAt) && filled($createdAt)) {
            $date = CarbonImmutable::parse($createdAt, (string) config('app.timezone', 'UTC'))->setTimezone($timezone);
        } else {
            $date = CarbonImmutable::now($timezone);
        }

        $prefix = 'TRXID' . $date->format('ymd');

        do {
            $suffix = '';

            for ($index = 0; $index < 5; $index++) {
                $suffix .= self::RANDOM_ALPHABET[random_int(0, 35)];
            }

            $number = $prefix . $suffix;
        } while (MarketplaceOrder::query()->where('tenant_id', $tenantId)->where('order_number', $number)->exists());

        return $number;
    }
}
