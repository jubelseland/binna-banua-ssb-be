<?php

namespace App\Filament\App\Resources\Squads;

use App\Filament\App\Resources\TenantResource;
use App\Models\Squad;
use App\Models\User;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SquadResource extends TenantResource
{
    protected static ?string $model = Squad::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Siswa';

    protected static ?string $navigationLabel = 'Squad';

    protected static ?string $modelLabel = 'Squad';

    protected static ?string $pluralModelLabel = 'Squad';

    protected static string $viewPermission = 'squad.view';

    protected static ?string $createPermission = 'squad.create';

    protected static ?string $updatePermission = 'squad.update';

    protected static ?string $deletePermission = 'squad.delete';

    protected static array $formFields = [
        'age_class_id' => ['type' => 'relation', 'model' => 'App\Models\AgeClass', 'display' => 'name', 'label' => 'Usia'],
        'name' => ['type' => 'text', 'label' => 'Nama'],
        'code' => ['type' => 'text', 'label' => 'Kode'],
        'is_active' => ['type' => 'boolean', 'label' => 'Status'],
    ];

    public static function table(Table $table): Table
    {
        return parent::table($table)->columns([
            TextColumn::make('code')->label('Kode')->searchable()->sortable(),
            TextColumn::make('name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('ageClass.name')->label('Usia')->searchable()->sortable(),
            TextColumn::make('is_active')
                ->label('Status')
                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                ->badge(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSquads::route('/'),
            'view' => Pages\ViewSquad::route('/{record}'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\StudentMembershipsRelationManager::class,
            RelationManagers\CoachAssignmentsRelationManager::class,
            RelationManagers\ProgressionRulesRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user instanceof User && static::isCoachScoped($user)) {
            $coachProfileId = $user->coachProfile?->getKey();

            if ($coachProfileId === null) {
                return $query->whereKey('__no_coach_scope__');
            }

            $query->whereHas('coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery
                ->active()
                ->where('coach_profile_id', $coachProfileId));
        }

        return $query;
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }
}
