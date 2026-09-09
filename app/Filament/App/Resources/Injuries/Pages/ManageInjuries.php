<?php

namespace App\Filament\App\Resources\Injuries\Pages;

use App\Filament\App\Resources\Injuries\InjuryResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Widgets\InjurySummaryStats;

class ManageInjuries extends ManageTenantRecords
{
    protected static string $resource = InjuryResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [InjurySummaryStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
