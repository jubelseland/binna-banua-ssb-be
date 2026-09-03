<?php

namespace App\Filament\App\Resources\CalendarEvents\Pages;

use App\Filament\App\Resources\CalendarEvents\CalendarEventResource;
use App\Filament\App\Resources\Pages\ManageTenantRecords;
use App\Models\User;
use App\Services\CalendarEventService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ManageCalendarEvents extends ManageTenantRecords
{
    protected static string $resource = CalendarEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createEvent')
                ->label('Tambah Event')
                ->schema(CalendarEventResource::calendarFormComponents())
                ->visible(fn (): bool => CalendarEventResource::canCreate())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    app(CalendarEventService::class)->create($user, $data);
                    Notification::make()->success()->title('Event kalender berhasil dibuat')->send();
                }),
        ];
    }
}
