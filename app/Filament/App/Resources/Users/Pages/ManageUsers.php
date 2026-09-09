<?php

namespace App\Filament\App\Resources\Users\Pages;

use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Resources\Users\UserResource;

class ManageUsers extends ManageTenantRecords
{
    protected static string $resource = UserResource::class;
}
