<?php

namespace App\Filament\App\Resources\Injuries\Pages;

use App\Filament\App\Resources\Injuries\InjuryResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;

class ManageInjuries extends ManageTenantRecords
{
    protected static string $resource = InjuryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
