<?php

namespace App\Filament\App\Resources\Schedules;

use App\Filament\App\Resources\TenantResource;
use App\Models\CoachProfile;
use App\Models\Squad;
use App\Models\TournamentTeam;
use App\Models\TrainingPeriod;
use App\Models\TrainingScheduleTemplate;
use App\Models\User;
use App\Services\ScheduleTemplateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ScheduleResource extends TenantResource
{
    protected static ?string $model = TrainingScheduleTemplate::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Latihan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Jadwal Latihan';

    protected static ?string $modelLabel = 'Jadwal Latihan';

    protected static ?string $pluralModelLabel = 'Jadwal Latihan';

    protected static string $viewPermission = 'schedule.view';

    protected static ?string $createPermission = 'schedule.create';

    protected static ?string $updatePermission = 'schedule.update';

    protected static ?string $deletePermission = 'schedule.delete';

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::scheduleFormComponents());
    }

    /** @return array<int, Component> */
    public static function scheduleFormComponents(): array
    {
        return [
            Select::make('training_period_id')
                ->label('Periode akademik')
                ->options(fn (): array => TrainingPeriod::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderByDesc('start_date')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload(),
            Select::make('squad_id')
                ->label('Squad')
                ->options(fn (): array => Squad::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->nullable()
                ->live()
                ->required(fn (Get $get): bool => blank($get('tournament_team_id')))
                ->afterStateUpdated(function (Set $set, ?string $state): void {
                    if (filled($state)) {
                        $set('tournament_team_id', null);
                    }
                }),
            Select::make('tournament_team_id')
                ->label('Tournament Team')
                ->options(fn (): array => TournamentTeam::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->nullable()
                ->live()
                ->required(fn (Get $get): bool => blank($get('squad_id')))
                ->afterStateUpdated(function (Set $set, ?string $state): void {
                    if (filled($state)) {
                        $set('squad_id', null);
                    }
                }),
            Select::make('coach_profile_id')
                ->label('Pelatih')
                ->options(fn (): array => CoachProfile::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->with('employee')
                    ->get()
                    ->mapWithKeys(fn (CoachProfile $coach): array => [$coach->id => $coach->employee?->full_name ?? $coach->id])
                    ->all())
                ->searchable()
                ->preload()
                ->nullable(),
            TextInput::make('day_of_week')->label('Hari (1 Senin - 7 Minggu)')->numeric()->integer()->minValue(1)->maxValue(7)->required(),
            TextInput::make('start_time')->label('Jam mulai')->placeholder('HH:MM')->required()->rule('date_format:H:i'),
            TextInput::make('end_time')->label('Jam selesai')->placeholder('HH:MM')->required()->rule('date_format:H:i'),
            DatePicker::make('starts_on')->label('Berlaku mulai')->required(),
            DatePicker::make('ends_on')->label('Berlaku sampai')->required()->afterOrEqual('starts_on'),
            TextInput::make('location')->label('Lokasi')->maxLength(150),
            Textarea::make('training_focus')->label('Fokus latihan')->rows(3),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('trainingPeriod.name')->label('Periode')->searchable()->sortable(),
                TextColumn::make('squad.name')->label('Squad')->searchable()->sortable(),
                TextColumn::make('tournamentTeam.name')->label('Tournament Team')->searchable()->sortable(),
                TextColumn::make('day_of_week')->label('Hari')->sortable(),
                TextColumn::make('start_time')->label('Mulai')->sortable(),
                TextColumn::make('end_time')->label('Selesai')->sortable(),
                TextColumn::make('location')->label('Lokasi')->searchable(),
                TextColumn::make('is_active')->label('Status')->badge(),
            ])
            ->recordActions([
                Action::make('editSchedule')
                    ->label('Edit')
                    ->schema(static::scheduleFormComponents())
                    ->fillForm(fn (Model $record): array => $record->only([
                        'training_period_id', 'squad_id', 'tournament_team_id', 'coach_profile_id', 'day_of_week',
                        'start_time', 'end_time', 'starts_on', 'ends_on', 'location', 'training_focus', 'is_active',
                    ]))
                    ->visible(fn (Model $record): bool => static::canEdit($record))
                    ->action(function (Model $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        app(ScheduleTemplateService::class)->update($user, (string) $record->getKey(), $data);
                    }),
                DeleteAction::make()
                    ->visible(fn (Model $record): bool => static::canDelete($record)),
            ]);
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

            $query->where(function (Builder $scheduleQuery) use ($coachProfileId): void {
                $scheduleQuery
                    ->where('coach_profile_id', $coachProfileId)
                    ->orWhereHas('squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId))
                    ->orWhereHas('tournamentTeam.squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId));
            });
        }

        return $query;
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSchedules::route('/'),
        ];
    }
}
