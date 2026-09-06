<?php

namespace App\Filament\App\Resources\MarketplaceProducts\Pages;

use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMarketplaceProduct extends ViewRecord
{
    protected static string $resource = MarketplaceProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
