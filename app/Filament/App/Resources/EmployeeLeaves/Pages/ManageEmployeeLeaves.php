<?php

namespace App\Filament\App\Resources\EmployeeLeaves\Pages;

use App\Filament\App\Resources\EmployeeLeaves\EmployeeLeaveResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Filament\App\Widgets\EmployeeLeaveSummaryStats;
use App\Models\User;
use App\Services\EmployeeLeaveService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ManageEmployeeLeaves extends ManageTenantRecords
{
    protected static string $resource = EmployeeLeaveResource::class;

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [EmployeeLeaveSummaryStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createLeave')
                ->label('Ajukan Izin')
                ->schema(EmployeeLeaveResource::createFormComponents())
                ->visible(fn (): bool => EmployeeLeaveResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);

                    app(EmployeeLeaveService::class)->createForWeb($user, $data);
                    Notification::make()->success()->title('Izin Official diajukan')->send();
                }),
        ];
    }
}
