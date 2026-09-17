<?php

namespace App\Filament\App\Resources\FinancePaymentAttempts\Pages;

use App\Filament\App\Resources\FinancePaymentAttempts\FinancePaymentAttemptResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Widgets\FinancePaymentAttemptSummaryStats;
use Filament\Pages\Concerns\ExposesTableToWidgets;

class ManageFinancePaymentAttempts extends ManageTenantRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = FinancePaymentAttemptResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [FinancePaymentAttemptSummaryStats::class];
    }
}
