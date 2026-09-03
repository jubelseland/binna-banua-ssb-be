<?php

namespace App\Filament\App\Resources\TrainingSessions;

use App\Filament\App\Resources\TenantResource;
use App\Models\CoachProfile;
use App\Models\Squad;
use App\Models\TournamentTeam;
use App\Models\TrainingPeriod;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\AttendanceQrService;
use App\Services\TrainingSessionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TrainingSessionResource extends TenantResource
{
    protected static ?string $model = TrainingSession::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Latihan';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Training Session';

    protected static ?string $modelLabel = 'Training Session';

    protected static ?string $pluralModelLabel = 'Training Session';

    protected static string $viewPermission = 'session.view';

    protected static ?string $createPermission = 'session.create';

    protected static ?string $updatePermission = 'session.update';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('notes')->label('Catatan')->rows(3)->readOnly(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('session_date')->label('Tanggal')->date()->sortable(),
                TextColumn::make('squad.name')->label('Squad')->searchable()->sortable(),
                TextColumn::make('tournamentTeam.name')->label('Tournament Team')->searchable()->sortable(),
                TextColumn::make('coachProfile.employee.full_name')->label('Pelatih')->searchable(),
                TextColumn::make('start_time')->label('Mulai')->sortable(),
                TextColumn::make('end_time')->label('Selesai')->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('attendance_opened_at')->label('Absensi dibuka')->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    TrainingSession::STATUS_SCHEDULED => 'Terjadwal',
                    TrainingSession::STATUS_COMPLETED => 'Selesai',
                    TrainingSession::STATUS_CANCELLED => 'Dibatalkan',
                ]),
            ])
            ->recordActions([
                Action::make('editSnapshot')
                    ->label('Edit Session')
                    ->schema(static::snapshotFormComponents())
                    ->fillForm(fn (TrainingSession $record): array => $record->only([
                        'session_date', 'start_time', 'end_time', 'training_period_id', 'location', 'training_focus', 'notes',
                    ]))
                    ->visible(fn (TrainingSession $record): bool => static::canEdit($record))
                    ->action(function (TrainingSession $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        app(TrainingSessionService::class)->update($user, $record, $data);
                        Notification::make()->success()->title('Session diperbarui')->send();
                    }),
                Action::make('reschedule')
                    ->label('Reschedule')
                    ->schema([
                        DatePicker::make('session_date')->label('Tanggal')->required(),
                        TimePicker::make('start_time')->label('Mulai')->seconds(false)->required(),
                        TimePicker::make('end_time')->label('Selesai')->seconds(false)->required(),
                    ])
                    ->fillForm(fn (TrainingSession $record): array => $record->only(['session_date', 'start_time', 'end_time']))
                    ->visible(fn (TrainingSession $record): bool => static::canAction($record, 'session.reschedule'))
                    ->action(function (TrainingSession $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canAction($record, 'session.reschedule'), 403);
                        app(TrainingSessionService::class)->reschedule($user, $record, $data);
                        Notification::make()->success()->title('Session dijadwalkan ulang')->send();
                    }),
                Action::make('changeCoach')
                    ->label('Ganti Pelatih')
                    ->schema([
                        Select::make('coach_profile_id')
                            ->label('Pelatih')
                            ->options(fn (): array => CoachProfile::query()
                                ->where('tenant_id', auth()->user()?->tenant_id)
                                ->with('employee')
                                ->get()
                                ->mapWithKeys(fn (CoachProfile $coach): array => [$coach->id => $coach->employee?->full_name ?? (string) $coach->id])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->nullable(),
                    ])
                    ->fillForm(fn (TrainingSession $record): array => $record->only(['coach_profile_id']))
                    ->visible(fn (TrainingSession $record): bool => static::canAction($record, 'session.change_coach'))
                    ->action(function (TrainingSession $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canAction($record, 'session.change_coach'), 403);
                        app(TrainingSessionService::class)->changeCoach($user, $record, $data['coach_profile_id'] ?? null);
                        Notification::make()->success()->title('Sesi pelatih diperbarui')->send();
                    }),
                Action::make('openAttendance')
                    ->label('Buka Absensi')
                    ->color('info')
                    ->visible(fn (TrainingSession $record): bool => static::canView($record)
                        && $record->status === TrainingSession::STATUS_SCHEDULED
                        && $record->attendance_opened_at === null
                        && static::allowsPermission('session.attendance.open'))
                    ->action(function (TrainingSession $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        app(TrainingSessionService::class)->openAttendance($user, $record);
                        Notification::make()->success()->title('Absensi session dibuka')->send();
                    }),
                Action::make('showQr')
                    ->label('Tampilkan QR')
                    ->schema([Textarea::make('qr_token')->label('QR Token (berubah setiap 60 detik)')->readOnly()->rows(5)])
                    ->fillForm(function (TrainingSession $record): array {
                        return ['qr_token' => app(AttendanceQrService::class)->issue($record)];
                    })
                    ->visible(fn (TrainingSession $record): bool => static::canView($record)
                        && $record->attendance_opened_at !== null
                        && $record->attendance_closed_at === null
                        && static::allowsPermission('session.attendance.view'))
                    ->action(fn (): null => null),
                Action::make('closeAttendance')
                    ->label('Tutup Absensi')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (TrainingSession $record): bool => static::canView($record)
                        && $record->attendance_opened_at !== null
                        && $record->attendance_closed_at === null
                        && static::allowsPermission('session.attendance.close'))
                    ->action(function (TrainingSession $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        app(TrainingSessionService::class)->closeAttendance($user, $record);
                        Notification::make()->success()->title('Absensi session ditutup')->send();
                    }),
                Action::make('complete')
                    ->label('Selesaikan')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (TrainingSession $record): bool => static::canView($record)
                        && $record->status === TrainingSession::STATUS_SCHEDULED
                        && static::allowsPermission('session.complete'))
                    ->action(function (TrainingSession $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        app(TrainingSessionService::class)->complete($user, $record);
                        Notification::make()->success()->title('Session diselesaikan')->send();
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->schema([Textarea::make('reason')->label('Alasan')->required()->rows(3)])
                    ->visible(fn (TrainingSession $record): bool => static::canView($record)
                        && $record->status === TrainingSession::STATUS_SCHEDULED
                        && static::allowsPermission('session.cancel'))
                    ->action(function (TrainingSession $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        app(TrainingSessionService::class)->cancel($user, $record, $data['reason']);
                        Notification::make()->success()->title('Session dibatalkan')->send();
                    }),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission('session.view'))) {
            return parent::getEloquentQuery()->whereKey('__no_session_access__');
        }

        return app(TrainingSessionService::class)->queryForWeb($user);
    }

    protected static function allowsPermission(string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission($permission));
    }

    protected static function canAction(TrainingSession $record, string $permission): bool
    {
        return static::canView($record) && static::allowsPermission($permission) && $record->status === TrainingSession::STATUS_SCHEDULED && $record->attendance_opened_at === null;
    }

    /** @return array<int, Component> */
    public static function createFormComponents(): array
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
                ->preload()
                ->nullable(),
            Select::make('squad_id')
                ->label('Squad')
                ->options(fn (): array => Squad::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->live()
                ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $state !== null ? $set('tournament_team_id', null) : null)
                ->searchable()
                ->preload()
                ->nullable(),
            Select::make('tournament_team_id')
                ->label('Tournament Team')
                ->options(fn (): array => TournamentTeam::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->live()
                ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $state !== null ? $set('squad_id', null) : null)
                ->searchable()
                ->preload()
                ->nullable(),
            Select::make('coach_profile_id')
                ->label('Pelatih')
                ->options(fn (): array => CoachProfile::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->with('employee')
                    ->get()
                    ->mapWithKeys(fn (CoachProfile $coach): array => [$coach->id => $coach->employee?->full_name ?? (string) $coach->id])
                    ->all())
                ->searchable()
                ->preload()
                ->nullable(),
            ...static::snapshotFormComponents(),
        ];
    }

    /** @return array<int, Component> */
    public static function snapshotFormComponents(): array
    {
        return [
            DatePicker::make('session_date')->label('Tanggal')->required(),
            TimePicker::make('start_time')->label('Mulai')->seconds(false)->required(),
            TimePicker::make('end_time')->label('Selesai')->seconds(false)->required(),
            TextInput::make('location')->label('Lokasi')->maxLength(150),
            TextInput::make('training_focus')->label('Fokus latihan')->maxLength(150),
            Textarea::make('notes')->label('Catatan')->rows(3),
        ];
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->tenant_id !== null
            && ($user->hasRole('admin') || $user->hasPermission('session.view'))
            && static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageTrainingSessions::route('/'),
        ];
    }
}
