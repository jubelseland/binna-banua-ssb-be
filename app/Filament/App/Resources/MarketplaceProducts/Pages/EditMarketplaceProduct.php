<?php

namespace App\Filament\App\Resources\MarketplaceProducts\Pages;

use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use Filament\Resources\Pages\EditRecord;

class EditMarketplaceProduct extends EditRecord
{
    protected static string $resource = MarketplaceProductResource::class;

    protected static ?string $title = 'Edit Produk';
}
