<?php

namespace App\Filament\App\Resources\Employees\Pages;

use App\Filament\App\Resources\Employees\EmployeeResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Models\User;
use App\Services\EmployeeService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ManageEmployees extends ManageTenantRecords
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createEmployee')
                ->label('Tambah Employee')
                ->schema(EmployeeResource::employeeFormComponents())
                ->visible(fn (): bool => EmployeeResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    app(EmployeeService::class)->create($user, $data);
                    Notification::make()->success()->title('Employee dibuat')->send();
                }),
        ];
    }
}
