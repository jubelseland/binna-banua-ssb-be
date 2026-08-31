<?php

namespace App\Filament\App\Resources\Roles\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Roles\RoleResource;

class ManageRoles extends ManageTenantRecords
{
    protected static string $resource = RoleResource::class;
}
