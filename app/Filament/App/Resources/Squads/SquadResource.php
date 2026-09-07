<?php

namespace App\Filament\App\Resources\Squads;

use App\Filament\App\Resources\TenantResource;
use App\Models\Squad;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class SquadResource extends TenantResource
{
    protected static ?string $model = Squad::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Siswa';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Data Tim';

    protected static ?string $modelLabel = 'Data Tim';

    protected static ?string $pluralModelLabel = 'Data Tim';

    protected static string $viewPermission = 'squad.view';

    protected static ?string $createPermission = 'squad.create';

    protected static ?string $updatePermission = 'squad.update';

    protected static ?string $deletePermission = 'squad.delete';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Tim')
                ->columnSpanFull()
                ->schema([
                    Select::make('age_class_id')
                        ->label('Kelompok Usia')
                        ->relationship(
                            'ageClass',
                            'name',
                            fn (Builder $query): Builder => $query->where('tenant_id', auth()->user()?->tenant_id),
                        )
                        ->searchable()
                        ->preload()
                        ->required(),
                    Grid::make(1)->schema([
                        TextInput::make('name')
                            ->label('Nama Tim')
                            ->placeholder('Contoh: Tim Utama')
                            ->required()
                            ->maxLength(100)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('code', static::codeFromName($state))),
                        TextInput::make('code')
                            ->label('Kode Tim')
                            ->placeholder('Contoh: tim_utama')
                            ->helperText('Kode otomatis dari nama, lowercase dan spasi diganti underscore. Kode tetap bisa diedit.')
                            ->required()
                            ->alphaDash()
                            ->maxLength(50),
                    ]),
                    Toggle::make('is_active')
                        ->label('Status aktif')
                        ->default(true),
                ]),
        ]);
    }

    public static function codeFromName(?string $name): string
    {
        return Str::slug($name ?? '', '_');
    }

    public static function table(Table $table): Table
    {
        return parent::table($table)->columns([
            TextColumn::make('name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('code')->label('Kode')->searchable()->sortable(),
            TextColumn::make('ageClass.name')->label('Kelompok Usia')->searchable()->sortable(),
            TextColumn::make('is_active')
                ->label('Status')
                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                ->badge(),
        ])->recordActions([
            EditAction::make()
                ->icon(Heroicon::OutlinedPencil)
                ->iconButton()
                ->tooltip('Ubah Tim')
                ->visible(fn (Model $record): bool => static::canEdit($record)),
            DeleteAction::make()
                ->icon(Heroicon::OutlinedTrash)
                ->iconButton()
                ->tooltip('Hapus Tim')
                ->visible(fn (Model $record): bool => static::canDelete($record)),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSquads::route('/'),
            'view' => Pages\ViewSquad::route('/{record}'),
            'management-view' => Pages\ViewManagedSquad::route('/{record}/management'),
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
