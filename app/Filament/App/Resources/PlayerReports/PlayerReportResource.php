<?php

namespace App\Filament\App\Resources\PlayerReports;

use App\Filament\App\Resources\TenantResource;
use App\Models\AgeClass;
use App\Models\PlayerReport;
use App\Models\Squad;
use App\Models\Student;
use App\Models\TrainingPeriod;
use App\Models\User;
use App\Services\PlayerReportService;
use App\Support\DocumentStorage;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Component as LivewireComponent;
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

    private static function reportFileUpload(bool | Closure $required = false): FileUpload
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
            ->required($required === false ? fn (string $operation): bool => $operation === 'create' : $required);
    }

    private static function activeTrainingPeriodLabel(): string
    {
        return static::trainingPeriodLabel(static::activeTrainingPeriod()?->getKey());
    }

    private static function trainingPeriodLabel(?string $periodId): string
    {
        $period = filled($periodId)
            ? TrainingPeriod::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->find($periodId)
            : null;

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
                TextColumn::make('name')->label('Siswa')->searchable()->sortable(),
                TextColumn::make('student_squad')
                    ->label('Tim')
                    ->state(fn (Student $record): string => static::studentSquadName($record))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('student_age_class')
                    ->label('Kelompok usia')
                    ->state(fn (Student $record): string => static::studentAgeClassName($record))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('report_status')
                    ->label('Status rapor')
                    ->state(fn (Student $record): string => static::studentReport($record) === null ? 'Belum diupload' : 'Sudah diupload')
                    ->badge()
                    ->color(fn (Student $record): string => static::studentReport($record) === null ? 'warning' : 'success'),
                TextColumn::make('original_name')
                    ->label('Nama file')
                    ->state(fn (Student $record): ?string => static::studentReport($record)?->original_name)
                    ->placeholder('-')
                    ->limit(35)
                    ->tooltip(fn (Student $record): ?string => static::studentReport($record)?->original_name),
            ])
            ->filters([
                static::periodFilter(),
                static::ageClassFilter(),
                static::squadFilter(),
            ])
            ->defaultSort('name')
            ->records(fn (array $filters, ?string $search, int | string $page, int | string | null $recordsPerPage, ?string $sortColumn, ?string $sortDirection): LengthAwarePaginator => static::studentRosterRecords(
                $filters,
                $search,
                $page,
                $recordsPerPage,
                $sortColumn,
                $sortDirection,
            ))
            ->recordActions([
                Action::make('viewReport')
                    ->label('Lihat Rapor')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat Rapor')
                    ->url(fn (?Model $record): ?string => $record instanceof Student ? static::studentReportUrl($record) : null)
                    ->openUrlInNewTab()
                    ->visible(fn (?Model $record): bool => $record instanceof Student && static::canView($record) && static::studentReport($record) !== null),
                Action::make('uploadReport')
                    ->label(fn (?Model $record): string => static::studentReport($record instanceof Student ? $record : null) === null ? 'Upload Rapor' : 'Ganti Rapor')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->tooltip(fn (?Model $record): string => static::studentReport($record instanceof Student ? $record : null) === null ? 'Upload Rapor' : 'Ganti Rapor')
                    ->schema(static::rowReportFormComponents())
                    ->modalHeading(fn (?Model $record): string => (static::studentReport($record instanceof Student ? $record : null) === null ? 'Upload rapor ' : 'Ganti rapor ') . ($record?->name ?? 'siswa'))
                    ->visible(fn (?Model $record): bool => $record instanceof Student && (static::studentReport($record) === null ? static::canCreate() : static::canEdit($record)))
                    ->action(function (?Model $record, array $data, LivewireComponent $livewire): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        abort_unless($record instanceof Student, 404);

                        $periodId = $livewire instanceof HasTable
                            ? data_get($livewire->getTableFilterState('training_period_id'), 'value')
                            : null;
                        $periodId ??= static::activeTrainingPeriod()?->getKey();

                        abort_unless(filled($periodId), 422, 'Periode akademik aktif belum tersedia.');

                        $report = static::studentReport($record);

                        if ($report instanceof PlayerReport) {
                            app(PlayerReportService::class)->update($user, $report, $data);
                            Notification::make()->success()->title('Rapor berhasil diganti')->send();

                            return;
                        }

                        app(PlayerReportService::class)->create($user, [
                            ...$data,
                            'student_id' => $record->getKey(),
                            'training_period_id' => $periodId,
                        ]);

                        Notification::make()->success()->title('Rapor berhasil diunggah')->send();
                    }),
                Action::make('editReport')
                    ->label('Edit')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Edit Rapor')
                    ->schema(static::rowReportFormComponents())
                    ->modalHeading(fn (?Model $record): string => 'Ubah rapor ' . ($record?->name ?? 'siswa'))
                    ->fillForm(fn (?Model $record): array => ['file_path' => $record instanceof Student ? static::studentReport($record)?->file_path : null])
                    ->visible(fn (?Model $record): bool => $record instanceof Student && static::canEdit($record) && static::studentReport($record) !== null)
                    ->action(function (?Model $record, array $data): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User, 403);
                        abort_unless($record instanceof Student, 404);

                        $report = static::studentReport($record);
                        abort_unless($report instanceof PlayerReport, 404);

                        app(PlayerReportService::class)->update($user, $report, $data);
                        Notification::make()->success()->title('Rapor diperbarui')->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteReports')
                        ->label('Hapus rapor terpilih')
                        ->color('danger')
                        ->icon(Heroicon::OutlinedTrash)
                        ->requiresConfirmation()
                        ->action(function (Collection $records, LivewireComponent $livewire): void {
                            abort_unless(static::allows('report.delete'), 403);

                            $totalRecords = $records->count();
                            $periodId = $livewire instanceof HasTable
                                ? data_get($livewire->getTableFilterState('training_period_id'), 'value')
                                : null;
                            $periodId ??= static::activeTrainingPeriod()?->getKey();
                            $deletableRecords = $records->map(function (mixed $record) use ($periodId): ?PlayerReport {
                                if ($record instanceof PlayerReport) {
                                    return static::canDelete($record) ? $record : null;
                                }

                                if (! $record instanceof Student || blank($periodId)) {
                                    return null;
                                }

                                $report = $record->reports()->where('training_period_id', $periodId)->first();

                                return $report instanceof PlayerReport && static::canDelete($report) ? $report : null;
                            })->filter();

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
            ->label('Periode')
            ->options(fn (): array => TrainingPeriod::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->orderByDesc('start_date')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->preload()
            ->default(fn (): ?string => static::activeTrainingPeriod()?->getKey());
    }

    public static function ageClassFilter(): SelectFilter
    {
        return SelectFilter::make('age_class_id')
            ->label('Kelompok usia')
            ->options(fn (): array => AgeClass::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->preload()
            ->modifyFormFieldUsing(fn (Select $field): Select => $field
                ->live()
                ->afterStateUpdated(function (HasTable $livewire): void {
                    $filters = $livewire->tableFilters ?? [];
                    data_set($filters, 'squad_id.value', null);
                    $livewire->tableFilters = $filters;
                }));
    }

    public static function squadFilter(): SelectFilter
    {
        return SelectFilter::make('squad_id')
            ->label('Tim')
            ->options(fn (HasTable $livewire): array => static::squadOptionsForAgeClass(
                data_get($livewire->getTableFilterState('age_class_id'), 'value'),
            ))
            ->searchable()
            ->preload()
            ->modifyFormFieldUsing(fn (Select $field): Select => $field
                ->disabled(fn (HasTable $livewire): bool => blank(data_get($livewire->getTableFilterState('age_class_id'), 'value'))));
    }

    /** @return array<string, string> */
    private static function squadOptionsForAgeClass(?string $ageClassId): array
    {
        if (blank($ageClassId)) {
            return [];
        }

        return Squad::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->where('age_class_id', $ageClassId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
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
        if ($record instanceof Student) {
            $user = auth()->user();

            return $user instanceof User
                && Student::query()->where('tenant_id', $user->tenant_id)->whereKey($record->getKey())->exists();
        }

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

    /** @return LengthAwarePaginator<int, Student> */
    private static function studentRosterRecords(
        array $filters,
        ?string $search,
        int | string $page,
        int | string | null $recordsPerPage,
        ?string $sortColumn,
        ?string $sortDirection,
    ): LengthAwarePaginator {
        $periodId = data_get($filters, 'training_period_id.value')
            ?? static::activeTrainingPeriod()?->getKey();
        $ageClassId = data_get($filters, 'age_class_id.value');
        $squadId = data_get($filters, 'squad_id.value');

        $query = static::studentRosterQuery($periodId, $ageClassId, $squadId);

        if (filled($search)) {
            $query->where('students.name', 'like', '%' . addcslashes($search, '%_') . '%');
        }

        if ($sortColumn === 'name') {
            $query->orderBy('students.name', $sortDirection === 'desc' ? 'desc' : 'asc');
        }

        $perPage = $recordsPerPage === 'all'
            ? max($query->count(), 1)
            : max((int) ($recordsPerPage ?? 10), 1);

        return $query->paginate($perPage, ['*'], 'page', max((int) $page, 1));
    }

    /** @return Builder<Student> */
    public static function studentRosterQuery(?string $periodId, ?string $ageClassId = null, ?string $squadId = null): Builder
    {
        $user = auth()->user();
        $tenantId = $user instanceof User ? $user->tenant_id : null;
        $period = filled($periodId) && $tenantId !== null
            ? TrainingPeriod::query()->where('tenant_id', $tenantId)->find($periodId)
            : null;

        $query = Student::query()->where('students.tenant_id', $tenantId);

        if ($period === null) {
            return $query->whereKey('__no_training_period__');
        }

        $membershipScope = function (Builder | HasMany $membershipQuery) use ($period, $ageClassId, $squadId): void {
            $membershipQuery
                ->whereDate('starts_at', '<=', $period->end_date->toDateString())
                ->where(function (Builder $dateQuery) use ($period): void {
                    $dateQuery
                        ->whereNull('ends_at')
                        ->orWhereDate('ends_at', '>=', $period->start_date->toDateString());
                })
                ->when(filled($squadId), fn (Builder $query): Builder => $query->where('squad_id', $squadId))
                ->when(filled($ageClassId), fn (Builder $query): Builder => $query->whereHas('squad', fn (Builder $squadQuery): Builder => $squadQuery->where('age_class_id', $ageClassId)));
        };

        $query->whereHas('squadMemberships', $membershipScope);

        if ($user instanceof User && static::isCoachScoped($user)) {
            $coachProfileId = $user->coachProfile?->getKey();

            if ($coachProfileId === null) {
                return $query->whereKey('__no_coach_scope__');
            }

            $query->whereHas('squadMemberships', function (Builder $membershipQuery) use ($membershipScope, $coachProfileId): void {
                $membershipScope($membershipQuery);
                $membershipQuery->whereHas('squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery
                    ->active()
                    ->where('coach_profile_id', $coachProfileId));
            });
        }

        return $query
            ->with([
                'squadMemberships' => function (HasMany $membershipQuery) use ($membershipScope): void {
                    $membershipScope($membershipQuery);
                    $membershipQuery->orderByDesc('starts_at')->with('squad.ageClass');
                },
                'reports' => fn (HasMany $reportQuery): HasMany => $reportQuery->where('training_period_id', $period->getKey()),
            ])
            ->orderBy('students.name')
            ->orderBy('students.id');
    }

    /** @return array<int, Component> */
    private static function rowReportFormComponents(): array
    {
        return [
            Placeholder::make('period')
                ->label('Periode akademik')
                ->content(function (LivewireComponent $livewire): string {
                    $periodId = $livewire instanceof HasTable
                        ? data_get($livewire->getTableFilterState('training_period_id'), 'value')
                        : null;

                    return static::trainingPeriodLabel($periodId ?? static::activeTrainingPeriod()?->getKey());
                }),
            static::reportFileUpload(true),
        ];
    }

    private static function studentReport(?Student $student): ?PlayerReport
    {
        return $student?->relationLoaded('reports') ? $student->reports->first() : null;
    }

    private static function studentReportUrl(Student $student): ?string
    {
        $report = static::studentReport($student);

        return $report === null
            ? null
            : DocumentStorage::temporaryUrl($report->file_path, $report->original_name, $report->mime_type);
    }

    private static function studentSquadName(?Student $student): string
    {
        if ($student === null) {
            return '-';
        }

        $membership = $student->squadMemberships->first();

        return $membership?->squad?->name ?? '-';
    }

    private static function studentAgeClassName(?Student $student): string
    {
        if ($student === null) {
            return '-';
        }

        $membership = $student->squadMemberships->first();

        return $membership?->squad?->ageClass?->name ?? '-';
    }
}
