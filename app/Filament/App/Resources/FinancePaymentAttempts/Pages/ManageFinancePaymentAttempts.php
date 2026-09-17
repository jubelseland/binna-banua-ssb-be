<?php

namespace App\Filament\App\Resources\FinancePaymentAttempts\Pages;

use App\Filament\App\Resources\FinancePaymentAttempts\FinancePaymentAttemptResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;

class ManageFinancePaymentAttempts extends ManageTenantRecords
{
    protected static string $resource = FinancePaymentAttemptResource::class;
}
