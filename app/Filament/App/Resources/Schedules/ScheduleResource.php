<?php

namespace App\Filament\App\Resources\Schedules;

use App\Exceptions\ApiException;
use App\Filament\App\Resources\TenantResource;
use App\Models\Squad;
use App\Models\TrainingPeriod;
use App\Models\TrainingScheduleTemplate;
use App\Models\User;
use App\Services\ScheduleTemplateService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Throwable;
use UnitEnum;

class ScheduleResource extends TenantResource
{
    protected static ?string $model = TrainingScheduleTemplate::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Latihan';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Buat Jadwal';

    protected static ?string $modelLabel = 'Buat Jadwal';

    protected static ?string $pluralModelLabel = 'Jadwal';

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
            Hidden::make('training_period_id')
                ->default(fn (): ?string => TrainingPeriod::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->where('is_active', true)
                    ->value('id')),
            TextInput::make('active_period_label')
                ->label('Periode akademik aktif')
                ->default(fn (): string => static::activePeriodLabel())
                ->disabled()
                ->dehydrated(false),
            Select::make('squad_id')
                ->label('Tim')
                ->options(fn (): array => Squad::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->required(),
            Select::make('day_of_week')
                ->label('Hari')
                ->options(static::dayOptions())
                ->required(),
            TimePicker::make('start_time')->label('Jam mulai')->seconds(false)->required(),
            TimePicker::make('end_time')->label('Jam selesai')->seconds(false)->required(),
            TextInput::make('location')->label('Lokasi')->maxLength(150),
            Textarea::make('training_focus')->label('Materi')->rows(3),
            RichEditor::make('training_focus_description')
                ->label('Deskripsi materi')
                ->nullable()
                ->columnSpanFull(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('trainingPeriod.name')->label('Periode')->searchable()->sortable(),
                TextColumn::make('squad.name')->label('Tim')->searchable()->sortable(),
                TextColumn::make('day_of_week')->label('Hari')->state(fn (Model $record): string => static::dayOptions()[(int) $record->day_of_week] ?? (string) $record->day_of_week)->sortable(),
                TextColumn::make('start_time')->label('Mulai')->sortable(),
                TextColumn::make('end_time')->label('Selesai')->sortable(),
                TextColumn::make('location')->label('Lokasi')->searchable(),
                TextColumn::make('training_focus_description')->label('Deskripsi materi')->limit(80)->html(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('editSchedule')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit jadwal')
                    ->schema(static::scheduleFormComponents())
                    ->fillForm(function (TrainingScheduleTemplate $record): array {
                        $record->loadMissing('trainingPeriod');

                        return [
                            ...$record->only([
                                'training_period_id', 'squad_id', 'day_of_week', 'start_time', 'end_time', 'location', 'training_focus', 'training_focus_description', 'is_active',
                            ]),
                            'active_period_label' => static::periodLabel($record->trainingPeriod),
                        ];
                    })
                    ->visible(fn (Model $record): bool => static::canEdit($record))
                    ->action(function (Model $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);

                        static::runScheduleAction(
                            fn (): TrainingScheduleTemplate => app(ScheduleTemplateService::class)->update($user, (string) $record->getKey(), $data),
                            'Jadwal berhasil diperbarui',
                        );
                    }),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus jadwal')
                    ->visible(fn (Model $record): bool => static::canDelete($record)),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        $activePeriodId = TrainingPeriod::query()
            ->where('tenant_id', $user instanceof User ? $user->tenant_id : null)
            ->where('is_active', true)
            ->value('id');

        if ($activePeriodId === null) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('training_period_id', $activePeriodId);

        if ($user instanceof User && static::isCoachScoped($user)) {
            $coachProfileId = $user->coachProfile?->getKey();

            if ($coachProfileId === null) {
                return $query->whereKey('__no_coach_scope__');
            }

            $query->where(function (Builder $scheduleQuery) use ($coachProfileId): void {
                $scheduleQuery->whereHas('squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId));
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

    /** @return array<int, string> */
    public static function dayOptions(): array
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
    }

    public static function activePeriodLabel(): string
    {
        $period = TrainingPeriod::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->where('is_active', true)
            ->first();

        return static::periodLabel($period);
    }

    public static function periodLabel(?TrainingPeriod $period): string
    {
        return $period === null
            ? 'Belum ada periode akademik aktif'
            : sprintf(
                '%s (%s - %s)',
                $period->name,
                $period->start_date->format('d/m/Y'),
                $period->end_date->format('d/m/Y'),
            );
    }

    public static function runScheduleAction(Closure $callback, string $successTitle): void
    {
        try {
            $callback();

            Notification::make()
                ->success()
                ->title($successTitle)
                ->send();
        } catch (ApiException $exception) {
            Notification::make()
                ->danger()
                ->title(match ($exception->errorCode) {
                    'SCHEDULE_TEAM_OVERLAP', 'SCHEDULE_COACH_OVERLAP' => 'Jadwal bertabrakan',
                    'TRAINING_PERIOD_ACTIVE_NOT_FOUND' => 'Periode akademik aktif belum tersedia',
                    default => 'Jadwal tidak dapat diproses',
                })
                ->body($exception->getMessage())
                ->send();
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->danger()
                ->title('Jadwal tidak dapat diproses')
                ->body('Terjadi kesalahan saat menyimpan jadwal. Silakan coba lagi.')
                ->send();
        }
    }
}
