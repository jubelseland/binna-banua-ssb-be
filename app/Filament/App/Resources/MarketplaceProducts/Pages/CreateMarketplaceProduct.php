<?php

namespace App\Filament\App\Resources\MarketplaceProducts\Pages;

use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMarketplaceProduct extends CreateRecord
{
    protected static string $resource = MarketplaceProductResource::class;

    protected static ?string $title = 'Tambah Produk';
}
