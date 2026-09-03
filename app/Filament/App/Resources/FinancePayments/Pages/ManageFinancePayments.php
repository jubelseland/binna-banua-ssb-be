<?php

namespace App\Filament\App\Resources\FinancePayments\Pages;

use App\Filament\App\Resources\FinancePayments\FinancePaymentResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;

class ManageFinancePayments extends ManageTenantRecords
{
    protected static string $resource = FinancePaymentResource::class;
}
