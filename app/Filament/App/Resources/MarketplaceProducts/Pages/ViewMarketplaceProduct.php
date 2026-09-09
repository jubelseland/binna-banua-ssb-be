<?php

namespace App\Filament\App\Resources\MarketplaceProducts\Pages;

use App\Filament\App\Resources\MarketplaceProducts\MarketplaceProductResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewMarketplaceProduct extends ViewRecord
{
    protected static string $resource = MarketplaceProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editProduct')
                ->label('Edit Produk')
                ->url(fn (): string => MarketplaceProductResource::getUrl('edit', ['record' => $this->record])),
        ];
    }
}
