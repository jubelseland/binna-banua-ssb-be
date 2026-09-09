<?php

namespace App\Filament\App\Resources\MarketplaceOrders\Pages;

use App\Filament\App\Resources\MarketplaceOrders\MarketplaceOrderResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;

class ManageMarketplaceOrders extends ManageTenantRecords
{
    protected static string $resource = MarketplaceOrderResource::class;
}
