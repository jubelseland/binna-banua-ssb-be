<?php

namespace App\Filament\App\Resources\StudentLeaves\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\StudentLeaves\StudentLeaveResource;
use App\Filament\App\Widgets\StudentLeaveSummaryStats;

class ManageStudentLeaves extends ManageTenantRecords
{
    protected static string $resource = StudentLeaveResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [StudentLeaveSummaryStats::class];
    }
}
