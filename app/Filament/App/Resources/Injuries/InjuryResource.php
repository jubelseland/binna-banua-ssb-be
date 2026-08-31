<?php

namespace App\Filament\App\Resources\Injuries;

use App\Filament\App\Resources\TenantResource;
use App\Models\Injury;
use App\Models\Student;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\InjuryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class InjuryResource extends TenantResource
{
    protected static ?string $model = Injury::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Kesehatan';

    protected static ?string $navigationLabel = 'Cedera';

    protected static ?string $modelLabel = 'Cedera';

    protected static ?string $pluralModelLabel = 'Cedera';

    protected static string $viewPermission = 'injury.view';

    protected static ?string $createPermission = 'injury.create';

    protected static ?string $updatePermission = 'injury.update';

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formComponents());
    }

    /** @return array<int, Component> */
    public static function formComponents(): array
    {
        return [
            Select::make('student_id')->label('Siswa')->options(fn (): array => Student::query()->where('tenant_id', auth()->user()?->tenant_id)->orderBy('name')->pluck('name', 'id')->all())->searchable()->preload()->required(),
            Select::make('training_session_id')->label('Training Session')->options(fn (): array => TrainingSession::query()->where('tenant_id', auth()->user()?->tenant_id)->orderByDesc('session_date')->get()->mapWithKeys(fn (TrainingSession $session): array => [$session->id => $session->session_date?->format('d/m/Y') . ' ' . $session->start_time])->all())->searchable()->preload()->nullable(),
            DateTimePicker::make('occurred_at')->label('Waktu kejadian')->required(),
            TextInput::make('location')->label('Lokasi')->maxLength(200),
            TextInput::make('injury_type')->label('Jenis cedera')->required()->maxLength(100),
            Select::make('severity')->label('Tingkat keparahan')->options(['minor' => 'Ringan', 'moderate' => 'Sedang', 'severe' => 'Berat'])->required(),
            Textarea::make('initial_treatment')->label('Penanganan awal')->rows(3),
            Select::make('status')->label('Status')->options(['reported' => 'Dilaporkan', 'monitoring' => 'Pemantauan', 'referred' => 'Dirujuk', 'recovered' => 'Pulih', 'closed' => 'Ditutup'])->default('reported')->required(),
            Textarea::make('notes')->label('Catatan')->rows(3),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name')->label('Siswa')->searchable()->sortable(),
                TextColumn::make('occurred_at')->label('Waktu')->dateTime()->sortable(),
                TextColumn::make('injury_type')->label('Jenis cedera')->searchable(),
                TextColumn::make('severity')->label('Keparahan')->badge(),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['reported' => 'Dilaporkan', 'monitoring' => 'Pemantauan', 'referred' => 'Dirujuk', 'recovered' => 'Pulih', 'closed' => 'Ditutup']),
                SelectFilter::make('severity')->options(['minor' => 'Ringan', 'moderate' => 'Sedang', 'severe' => 'Berat']),
            ])
            ->recordActions([
                Action::make('editInjury')
                    ->label('Edit')
                    ->schema(static::formComponents())
                    ->fillForm(fn (Injury $record): array => $record->only(['student_id', 'training_session_id', 'occurred_at', 'location', 'injury_type', 'severity', 'status', 'initial_treatment', 'notes']))
                    ->visible(fn (Injury $record): bool => static::canEdit($record))
                    ->action(function (Injury $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canEdit($record), 403);
                        app(InjuryService::class)->update($user, $record, $data);
                        Notification::make()->success()->title('Data cedera diperbarui')->send();
                    }),
                Action::make('closeInjury')
                    ->label('Tutup')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Injury $record): bool => $record->status !== 'closed' && static::canView($record) && static::allowsPermission('injury.close'))
                    ->action(function (Injury $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canView($record) && static::allowsPermission('injury.close'), 403);
                        app(InjuryService::class)->close($user, $record);
                        Notification::make()->success()->title('Cedera ditutup')->send();
                    }),
            ]);
    }

    protected static function allowsPermission(string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission($permission));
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

            $query->whereHas('student.squadMemberships.squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId));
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
            'index' => Pages\ManageInjuries::route('/'),
        ];
    }

    public static function getRelations(): array
    {
        return [RelationManagers\InjuryReferralsRelationManager::class];
    }
}
