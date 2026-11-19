<?php

namespace App\Filament\App\Resources\FinanceBillQris\Pages;

use App\Filament\App\Resources\FinanceBillQris\FinanceBillQrisResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Support\Enums\Width;

class ManageFinanceBillQris extends ManageTenantRecords
{
    protected static string $resource = FinanceBillQrisResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Buat QRIS')
                ->modalHeading('Tambah QRIS Tagihan')
                ->modalWidth(Width::TwoExtraLarge)
                ->modalSubmitActionLabel('Simpan QRIS')
                ->createAnother(false)
                ->mutateDataUsing(function (array $data): array {
                    $user = auth()->user();

                    return $user instanceof User
                        ? [...$data, 'tenant_id' => $user->tenant_id]
                        : $data;
                })
                ->visible(fn (): bool => FinanceBillQrisResource::canCreate()),
        ];
    }
}
