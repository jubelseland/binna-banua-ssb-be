<?php

namespace App\Filament\App\Resources\Students\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Students\StudentResource;

class ManageStudents extends ManageTenantRecords
{
    protected static string $resource = StudentResource::class;
}
