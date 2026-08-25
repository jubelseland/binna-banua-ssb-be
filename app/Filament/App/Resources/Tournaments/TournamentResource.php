<?php

namespace App\Filament\App\Resources\Tournaments;

use App\Filament\App\Resources\Tournaments\Pages\EditTournament;
use App\Filament\App\Resources\Tournaments\Pages\ListTournaments;
use App\Filament\App\Resources\Tournaments\RelationManagers\ParticipantsRelationManager;
use App\Filament\App\Resources\Tournaments\RelationManagers\ResultsRelationManager;
use App\Filament\App\Resources\Tournaments\Schemas\TournamentForm;
use App\Filament\App\Resources\Tournaments\Tables\TournamentsTable;
use App\Models\Tournament;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** @extends resource<Tournament> */
class TournamentResource extends Resource
{
    protected static ?string $model = Tournament::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string | UnitEnum | null $navigationGroup = 'Kegiatan SSB';

    protected static ?string $navigationLabel = 'Turnamen';

    protected static ?string $modelLabel = 'turnamen';

    protected static ?string $pluralModelLabel = 'turnamen';

    public static function form(Schema $schema): Schema
    {
        return TournamentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TournamentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTournaments::route('/'),
            'edit' => EditTournament::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            ParticipantsRelationManager::class,
            ResultsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->with(['parentTournament:id,tenant_id,name', 'participants.student:id,tenant_id,name']);
    }
}
