<?php

namespace App\Filament\App\Resources\Tournaments\Pages;

use App\Filament\App\Resources\Tournaments\TournamentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ListTournaments extends ManageRecords
{
    protected static string $resource = TournamentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalHeading('Tambah turnamen')
                ->modalWidth('4xl')
                ->mutateDataUsing(fn (array $data): array => [
                    ...$data,
                    'tenant_id' => auth()->user()?->tenant_id,
                ]),
        ];
    }
}
