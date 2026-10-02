<?php

namespace App\Filament\App\Resources\PlayerReports;

use App\Filament\App\Resources\TenantResource;
use App\Models\PlayerReport;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\TrainingPeriod;
use App\Models\User;
use App\Services\PlayerReportService;
use App\Support\DocumentStorage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

/** @extends TenantResource<PlayerReport> */
class PlayerReportResource extends TenantResource
{
    protected static ?string $model = PlayerReport::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Rapor & Prestasi';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Daftar Rapor';

    protected static ?string $modelLabel = 'Rapor';

    protected static ?string $pluralModelLabel = 'Rapor';

    protected static string $viewPermission = 'report.view';

    protected static ?string $createPermission = 'report.create';

    protected static ?string $updatePermission = 'report.update';

    protected static ?string $deletePermission = 'report.delete';

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formComponents());
    }

    /** @return array<int, Component> */
    public static function formComponents(): array
    {
        return [
            static::studentSelect(),
            Select::make('training_period_id')->label('Periode akademik')->options(fn (): array => TrainingPeriod::query()->where('tenant_id', auth()->user()?->tenant_id)->orderByDesc('start_date')->pluck('name', 'id')->all())->searchable()->preload()->required(),
            static::reportFileUpload(),
        ];
    }

    /** @return array<int, Component> */
    public static function uploadFormComponents(): array
    {
        return [
            static::studentSelect(),
            Placeholder::make('active_period')
                ->label('Periode akademik')
                ->content(fn (): string => static::activeTrainingPeriodLabel()),
            static::reportFileUpload(),
        ];
    }

    public static function activeTrainingPeriod(): ?TrainingPeriod
    {
        $tenantId = auth()->user()?->tenant_id;

        if ($tenantId === null) {
            return null;
        }

        return TrainingPeriod::query()
            ->where('tenant_id', $tenantId)
            ->active()
            ->orderByDesc('start_date')
            ->first();
    }

    private static function studentSelect(): Select
    {
        return Select::make('student_id')
            ->label('Siswa')
            ->options(fn (): array => Student::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->preload()
            ->required();
    }

    private static function reportFileUpload(): FileUpload
    {
        return FileUpload::make('file_path')
            ->label('File rapor')
            ->disk('s3')
            ->visibility('private')
            ->previewable(false)
            ->maxSize(DocumentStorage::MAX_SIZE_KB)
            ->acceptedFileTypes(DocumentStorage::acceptedMimeTypes())
            ->helperText(DocumentStorage::uploadHelperText())
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => DocumentStorage::store($file, 'students/reports'))
            ->dehydrateStateUsing(fn (mixed $state): mixed => DocumentStorage::guardPath($state, 'students/reports'))
            ->storeFileNamesIn('original_name')
            ->required(fn (string $operation): bool => $operation === 'create');
    }

    private static function activeTrainingPeriodLabel(): string
    {
        $period = static::activeTrainingPeriod();

        if ($period === null) {
            return 'Belum ada periode akademik aktif.';
        }

        return sprintf(
            '%s (%s - %s)',
            $period->name,
            $period->start_date?->format('d/m/Y'),
            $period->end_date?->format('d/m/Y'),
        );
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name')->label('Siswa')->searchable()->sortable(),
                TextColumn::make('student_squad')
                    ->label('Tim')
                    ->state(fn (PlayerReport $record): string => static::studentSquadName($record->student))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('student_age_class')
                    ->label('Kelompok usia')
                    ->state(fn (PlayerReport $record): string => static::studentAgeClassName($record->student))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('trainingPeriod.name')->label('Periode')->searchable()->sortable(),
                TextColumn::make('original_name')->label('Nama file'),
            ])
            ->filters([
                static::periodFilter(),
            ])
            ->recordActions([
                Action::make('viewReport')
                    ->label('Lihat Rapor')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat Rapor')
                    ->url(fn (PlayerReport $record): ?string => DocumentStorage::temporaryUrl($record->file_path, $record->original_name, $record->mime_type))
                    ->openUrlInNewTab()
                    ->visible(fn (PlayerReport $record): bool => static::canView($record) && filled($record->file_path)),
                Action::make('editReport')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit Rapor')
                    ->schema(static::formComponents())
                    ->fillForm(fn (PlayerReport $record): array => $record->only(['student_id', 'training_period_id', 'file_path']))
                    ->visible(fn (PlayerReport $record): bool => static::canEdit($record))
                    ->action(function (PlayerReport $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        app(PlayerReportService::class)->update($user, $record, $data);
                        Notification::make()->success()->title('Rapor diperbarui')->send();
                    }),
                DeleteAction::make()
                    ->label('Hapus')
                    ->icon(Heroicon::OutlinedTrash)
                    ->iconButton()
                    ->tooltip('Hapus Rapor')
                    ->visible(fn (PlayerReport $record): bool => static::canDelete($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteReports')
                        ->label('Hapus rapor terpilih')
                        ->color('danger')
                        ->icon(Heroicon::OutlinedTrash)
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            abort_unless(static::allows('report.delete'), 403);

                            $totalRecords = $records
                                ->filter(fn (mixed $record): bool => $record instanceof PlayerReport)
                                ->count();
                            $deletableRecords = $records->filter(
                                fn (mixed $record): bool => $record instanceof PlayerReport && static::canDelete($record),
                            );

                            $deletableRecords->each(fn (PlayerReport $record): mixed => $record->delete());

                            $deletedCount = $deletableRecords->count();
                            $blockedCount = $totalRecords - $deletedCount;
                            $notification = Notification::make()
                                ->title("Menghapus {$deletedCount} dari {$totalRecords} rapor")
                                ->body($blockedCount > 0 ? "{$blockedCount} rapor tidak dapat dihapus." : null);

                            if ($deletedCount > 0) {
                                $notification->success()->send();

                                return;
                            }

                            $notification->warning()->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->visible(fn (): bool => static::allows('report.delete')),
                ]),
            ]);
    }

    public static function periodFilter(): SelectFilter
    {
        return SelectFilter::make('training_period_id')
            ->label('Periode rapor')
            ->options(fn (): array => TrainingPeriod::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->orderByDesc('start_date')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->preload();
    }

    /**
     * @param  Builder<PlayerReport>  $query
     * @return Builder<PlayerReport>
     */
    public static function applyPeriodFilter(Builder $query, ?string $periodId): Builder
    {
        return $query->when(filled($periodId), fn (Builder $reportQuery): Builder => $reportQuery->where('player_reports.training_period_id', $periodId));
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    /** @return Builder<PlayerReport> */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'trainingPeriod',
            'student.squadMemberships' => function (HasMany $membershipQuery): void {
                $membershipQuery
                    ->active()
                    ->orderByDesc('starts_at');
            },
            'student.squadMemberships.squad.ageClass',
        ]);
        $user = auth()->user();

        if ($user instanceof User && static::isCoachScoped($user)) {
            $coachProfileId = $user->coachProfile?->getKey();

            if ($coachProfileId === null) {
                return $query->whereKey('__no_coach_scope__');
            }

            $query->whereHas('student.squadMemberships.squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId));
        }

        return $query
            ->orderByDesc(
                TrainingPeriod::select('start_date')
                    ->whereColumn('training_periods.id', 'player_reports.training_period_id'),
            )
            ->orderByDesc('player_reports.created_at')
            ->orderByDesc('player_reports.id');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePlayerReports::route('/'),
        ];
    }

    private static function studentSquadName(?Student $student): string
    {
        if ($student === null) {
            return '-';
        }

        $membership = $student->squadMemberships
            ->where('status', StudentSquadMembership::STATUS_ACTIVE)
            ->sortByDesc('starts_at')
            ->first();

        return $membership?->squad?->name ?? '-';
    }

    private static function studentAgeClassName(?Student $student): string
    {
        if ($student === null) {
            return '-';
        }

        $membership = $student->squadMemberships
            ->where('status', StudentSquadMembership::STATUS_ACTIVE)
            ->sortByDesc('starts_at')
            ->first();

        return $membership?->squad?->ageClass?->name ?? '-';
    }
}
