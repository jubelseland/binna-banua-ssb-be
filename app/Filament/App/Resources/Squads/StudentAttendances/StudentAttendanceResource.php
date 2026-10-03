<?php

namespace App\Filament\App\Resources\Squads\StudentAttendances;

use App\Filament\App\Resources\TenantResource;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\TrainingPeriod;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\AttendanceSummaryService;
use App\Support\ImageStorage;
use App\Support\StudentValueLabel;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use UnitEnum;

class StudentAttendanceResource extends TenantResource
{
    protected static ?string $model = StudentAttendanceEntry::class;

    protected static ?string $slug = 'student-attendances';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Siswa';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Absensi Siswa';

    protected static ?string $modelLabel = 'Absensi Siswa';

    protected static ?string $pluralModelLabel = 'Absensi Siswa';

    protected static string $viewPermission = 'student_attendance.view';

    protected static ?string $createPermission = 'student_attendance.create';

    protected static ?string $updatePermission = 'student_attendance.update';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status')->label('Status')->options(static::statusOptions())->required(),
            Textarea::make('notes')->label('Catatan')->rows(3),
        ]);
    }

    /** @return array<int, Component> */
    public static function createFormComponents(): array
    {
        return [
            Select::make('training_session_id')
                ->label('Sesi latihan')
                ->options(function (): array {
                    $user = auth()->user();
                    $query = TrainingSession::query()
                        ->select(['id', 'session_date', 'start_time', 'end_time', 'status', 'coach_profile_id', 'squad_id', 'tournament_team_id', 'attendance_closed_at'])
                        ->where('tenant_id', $user?->tenant_id);

                    if ($user instanceof User && static::isCoachScoped($user)) {
                        $coachProfileId = $user->coachProfile?->getKey();

                        if ($coachProfileId === null) {
                            return [];
                        }

                        $query->where(function (Builder $sessionQuery) use ($coachProfileId): void {
                            $sessionQuery
                                ->where('coach_profile_id', $coachProfileId)
                                ->orWhereHas('squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId))
                                ->orWhereHas('tournamentTeam.squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId));
                        });
                    }

                    return $query
                        ->where('status', TrainingSession::STATUS_SCHEDULED)
                        ->orderByDesc('session_date')
                        ->get()
                        ->mapWithKeys(fn (TrainingSession $session): array => [$session->id => static::sessionLabel($session)])
                        ->all();
                })
                ->searchable()
                ->preload()
                ->required(),
            Select::make('student_id')
                ->label('Siswa')
                ->options(fn (Get $get): array => Student::query()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->required(),
            Select::make('status')->label('Status')->options(static::statusOptions())->required(),
            Textarea::make('notes')->label('Catatan')->rows(3),
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'hadir' => 'Hadir',
            'terlambat' => 'Terlambat',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'alpa' => 'Alpa',
        ];
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'hadir' => 'success',
            'terlambat' => 'warning',
            'izin', 'sakit' => 'info',
            'alpa' => 'danger',
            default => 'gray',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description(fn (Table $table): string => static::attendanceTableDescription($table->getLivewire()))
            ->columns([
                TextColumn::make('trainingSession.session_date')->label('Sesi')->date()->sortable(),
                TextColumn::make('trainingSession.status')
                    ->label('Status Sesi')
                    ->state(fn (StudentAttendanceEntry $record): string => static::sessionStatusLabel($record->trainingSession))
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->color(fn (StudentAttendanceEntry $record): string => static::sessionStatusColor($record->trainingSession)),
                TextColumn::make('student.name')->label('Siswa')->searchable()->sortable(),
                TextColumn::make('student_age_class')
                    ->label('Kelompok Usia')
                    ->state(fn (StudentAttendanceEntry $record): string => $record->student?->squadMemberships->first()?->squad?->ageClass?->name ?? '-')
                    ->badge(),
                TextColumn::make('student_squad')
                    ->label('Tim')
                    ->state(fn (StudentAttendanceEntry $record): string => $record->student?->squadMemberships->first()?->squad?->name ?? '-')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (?string $state): string => static::statusOptions()[$state] ?? '-')
                    ->badge()
                    ->color(fn (?string $state): string => static::statusColor($state)),
                TextColumn::make('source')->label('Sumber')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::source($state))->badge()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('checked_at')->label('Dicatat')->dateTime()->timezone(fn (): string => static::tenantTimezone())->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('check_in_distance_meters')->label('Jarak masuk (m)')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->groups([static::studentGroup()])
            ->defaultGroup('student.name')
            ->defaultSort('created_at', 'desc')
            ->groupingSettingsHidden()
            ->filters([
                SelectFilter::make('status')->options(static::statusOptions()),
                static::periodFilter(),
                static::dateRangeFilter(),
            ])
            ->filtersFormColumns(1)
            ->filtersFormWidth(Width::Medium)
            ->recordActions([
                Action::make('viewSelfie')
                    ->label('Lihat selfie masuk')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip('Lihat selfie masuk')
                    ->url(fn (StudentAttendanceEntry $record): ?string => ImageStorage::temporaryUrl($record->check_in_selfie_path))
                    ->openUrlInNewTab()
                    ->visible(fn (StudentAttendanceEntry $record): bool => static::canView($record) && filled($record->check_in_selfie_path)),
            ])
            ->poll('10s');
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if (! $user instanceof User || $user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission('student_attendance.view'))) {
            return $query->whereKey('__no_attendance_access__');
        }

        if (static::isCoachScoped($user)) {
            $coachProfileId = $user->coachProfile?->getKey();

            if ($coachProfileId === null) {
                return $query->whereKey('__no_coach_scope__');
            }

            $query->whereHas('trainingSession', function (Builder $sessionQuery) use ($coachProfileId): void {
                $sessionQuery->where(function (Builder $scopeQuery) use ($coachProfileId): void {
                    $scopeQuery
                        ->where('coach_profile_id', $coachProfileId)
                        ->orWhereHas('squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId))
                        ->orWhereHas('tournamentTeam.squad.coachAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->active()->where('coach_profile_id', $coachProfileId));
                });
            });
        }

        return $query
            ->select([
                'student_attendance_entries.id',
                'student_attendance_entries.tenant_id',
                'student_attendance_entries.training_session_id',
                'student_attendance_entries.student_id',
                'student_attendance_entries.status',
                'student_attendance_entries.source',
                'student_attendance_entries.checked_at',
                'student_attendance_entries.check_in_distance_meters',
                'student_attendance_entries.check_in_selfie_path',
                'student_attendance_entries.notes',
                'student_attendance_entries.created_at',
            ])
            ->with([
                'trainingSession:id,session_date,start_time,end_time,status,attendance_closed_at',
                'student:id,tenant_id,name',
                'student.squadMemberships' => function (Relation $membershipQuery): void {
                    $membershipQuery
                        ->select(['id', 'student_id', 'squad_id'])
                        ->where('status', 'active')
                        ->with([
                            'squad:id,name,age_class_id',
                            'squad.ageClass:id,name',
                        ]);
                },
            ])
            ->orderByDesc(
                TrainingSession::select('session_date')
                    ->whereColumn('training_sessions.id', 'student_attendance_entries.training_session_id'),
            )
            ->orderByDesc('student_attendance_entries.checked_at')
            ->orderByDesc('student_attendance_entries.created_at');
    }

    public static function dateRangeFilter(): Filter
    {
        return Filter::make('date_range')
            ->label('Rentang tanggal')
            ->schema([
                DatePicker::make('date_from')->label('Dari tanggal')->native(false),
                DatePicker::make('date_until')->label('Sampai tanggal')->native(false)->afterOrEqual('date_from'),
            ])
            ->columns(2)
            ->indicateUsing(fn (array $data): array => static::dateRangeIndicators($data))
            ->query(fn (Builder $query, array $data): Builder => static::applyDateRangeFilter($query, $data));
    }

    public static function periodFilter(): SelectFilter
    {
        return SelectFilter::make('training_period_id')
            ->label('Periode')
            ->options(fn (): array => static::periodOptions())
            ->default(fn (): ?string => static::activeTrainingPeriod()?->getKey())
            ->searchable()
            ->preload()
            ->query(fn (Builder $query, array $data): Builder => static::applyPeriodFilter($query, $data['value'] ?? null));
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

    private static function attendanceTableDescription(HasTable $livewire): string
    {
        $periodId = data_get($livewire->getTableFilterState('training_period_id'), 'value');
        $period = filled($periodId)
            ? TrainingPeriod::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->find($periodId)
            : null;
        $dateRange = $livewire->getTableFilterState('date_range') ?? [];
        $dateFrom = $dateRange['date_from'] ?? null;
        $dateUntil = $dateRange['date_until'] ?? null;

        $rangeLabel = match (true) {
            filled($dateFrom) || filled($dateUntil) => sprintf(
                'filter tanggal %s s/d %s',
                static::formatAttendanceDate($dateFrom, 'awal'),
                static::formatAttendanceDate($dateUntil, 'akhir'),
            ),
            $period !== null => sprintf(
                '%s (%s s/d %s)',
                $period->name,
                $period->start_date?->format('d/m/Y'),
                $period->end_date?->format('d/m/Y'),
            ),
            default => 'seluruh data',
        };

        return "Siswa: (Hadir + Terlambat) / Total sesi latihan × 100%. Izin, sakit, alpa, dan sesi tanpa absensi tidak dihitung. Periode: {$rangeLabel}.";
    }

    private static function formatAttendanceDate(mixed $date, string $fallback): string
    {
        return filled($date) ? Carbon::parse((string) $date)->format('d/m/Y') : $fallback;
    }

    /**
     * @param  Builder<StudentAttendanceEntry>  $query
     * @return Builder<StudentAttendanceEntry>
     */
    public static function applyPeriodFilter(Builder $query, ?string $periodId): Builder
    {
        if (blank($periodId)) {
            return $query;
        }

        $period = TrainingPeriod::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->find($periodId);

        if ($period === null) {
            return $query->whereKey('__no_training_period__');
        }

        return $query->whereHas('trainingSession', function (Builder $sessionQuery) use ($period): void {
            $sessionQuery
                ->where('training_period_id', $period->getKey())
                ->whereDate('session_date', '>=', $period->start_date->toDateString())
                ->whereDate('session_date', '<=', $period->end_date->toDateString());
        });
    }

    /** @param array<string, mixed>|string|null $dateFrom */
    public static function applyDateRangeFilter(Builder $query, array | string | null $dateFrom, ?string $dateUntil = null): Builder
    {
        if (is_array($dateFrom)) {
            $data = $dateFrom;
            $dateFrom = $data['date_from'] ?? $data['from'] ?? null;
            $dateUntil = $data['date_until'] ?? $data['until'] ?? null;
        }

        return $query->when(
            filled($dateFrom) || filled($dateUntil),
            function (Builder $attendanceQuery) use ($dateFrom, $dateUntil): void {
                $attendanceQuery->whereHas('trainingSession', function (Builder $sessionQuery) use ($dateFrom, $dateUntil): void {
                    $sessionQuery
                        ->when(filled($dateFrom), fn (Builder $query): Builder => $query->whereDate('session_date', '>=', $dateFrom))
                        ->when(filled($dateUntil), fn (Builder $query): Builder => $query->whereDate('session_date', '<=', $dateUntil));
                });
            },
        );
    }

    public static function applyStatusFilter(Builder $query, ?string $status): Builder
    {
        return $query->when(filled($status), fn (Builder $statusQuery): Builder => $statusQuery->where('status', $status));
    }

    private static function studentGroup(): Group
    {
        return Group::make('student.name')
            ->label('Nama siswa')
            ->collapsible()
            ->titlePrefixedWithLabel(false)
            ->orderQueryUsing(fn (Builder $query): Builder => $query
                ->reorder()
                ->orderByRaw('MAX(student_attendance_entries.created_at) OVER (PARTITION BY student_attendance_entries.student_id) DESC')
                ->orderBy('student_attendance_entries.student_id')
                ->orderByDesc('student_attendance_entries.created_at')
                ->orderByDesc('student_attendance_entries.id'))
            ->getTitleFromRecordUsing(fn (StudentAttendanceEntry $record): HtmlString => static::studentGroupTitle($record))
            ->getDescriptionFromRecordUsing(fn (StudentAttendanceEntry $record): ?HtmlString => static::studentGroupDescription($record));
    }

    private static function studentGroupTitle(StudentAttendanceEntry $record): HtmlString
    {
        $name = $record->student?->name ?? 'Siswa tidak ditemukan';
        $period = static::activeTrainingPeriod();
        $user = auth()->user();

        if (! $user instanceof User || $period === null || $record->student_id === null) {
            return new HtmlString(e($name));
        }

        $student = Student::query()
            ->where('tenant_id', $user->tenant_id)
            ->find($record->student_id);

        if ($student === null) {
            return new HtmlString(e($name));
        }

        $sessionIds = TrainingSession::query()
            ->where('tenant_id', $student->tenant_id)
            ->where('training_period_id', $period->getKey())
            ->whereDate('session_date', '>=', $period->start_date->toDateString())
            ->whereDate('session_date', '<=', $period->end_date->toDateString())
            ->where('status', '!=', TrainingSession::STATUS_CANCELLED)
            ->where(function (Builder $sessionQuery) use ($student): void {
                $sessionQuery
                    ->whereHas('squad.memberships', fn (Builder $membershipQuery): Builder => $membershipQuery
                        ->where('student_id', $student->id)
                        ->whereColumn('student_squad_memberships.starts_at', '<=', 'training_sessions.session_date')
                        ->where(function (Builder $membershipDateQuery): void {
                            $membershipDateQuery
                                ->whereNull('student_squad_memberships.ends_at')
                                ->orWhereColumn('student_squad_memberships.ends_at', '>=', 'training_sessions.session_date');
                        }))
                    ->orWhereHas('tournamentTeam.rosters', fn (Builder $rosterQuery): Builder => $rosterQuery
                        ->where('student_id', $student->id));
            })
            ->pluck('id');
        $attendedSessions = StudentAttendanceEntry::query()
            ->where('tenant_id', $student->tenant_id)
            ->where('student_id', $student->id)
            ->whereIn('training_session_id', $sessionIds)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->count();
        $percentage = $sessionIds->count() > 0
            ? round(($attendedSessions / $sessionIds->count()) * 100, 1)
            : 0.0;

        return new HtmlString(sprintf(
            '%s (Persentase: %s)',
            e($name),
            number_format($percentage, 1, '.', '') . '%',
        ));
    }

    private static function studentGroupDescription(StudentAttendanceEntry $record): ?HtmlString
    {
        $user = auth()->user();
        $period = static::activeTrainingPeriod();

        if (! $user instanceof User || $period === null || $record->student_id === null) {
            return null;
        }

        $arguments = Js::from([
            'student_id' => (string) $record->student_id,
            'person_name' => $record->student?->name ?? 'Siswa tidak ditemukan',
        ])->toHtml();

        return new HtmlString(sprintf(
            '<button type="button" wire:click.stop="mountAction(\'attendanceSummary\', %s)" class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium text-primary-600 ring-1 ring-inset ring-primary-200 hover:bg-primary-50">Detail</button>',
            $arguments,
        ));
    }

    /** @return array<string, string> */
    public static function periodOptions(): array
    {
        return TrainingPeriod::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->orderByDesc('start_date')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function renderAttendanceSummary(array $arguments, Get $get): HtmlString
    {
        $periodId = $get('training_period_id');
        $period = filled($periodId)
            ? TrainingPeriod::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->find($periodId)
            : null;

        if ($period === null) {
            return new HtmlString('<p class="text-sm text-gray-500">Pilih periode untuk melihat detail absensi.</p>');
        }

        $summary = static::attendanceSummary(
            $arguments,
            $period,
            $get('date_from'),
            $get('date_until'),
        );

        if ($summary === null) {
            return new HtmlString('<p class="text-sm text-gray-500">Belum ada data absensi pada filter tersebut.</p>');
        }

        $items = [
            ['Hadir', $summary['present_sessions'] ?? 0],
            ['Terlambat', $summary['late_sessions'] ?? 0],
            ['Izin', $summary['permission_sessions'] ?? 0],
            ['Sakit', $summary['sick_sessions'] ?? 0],
            ['Alpa', $summary['alpha_sessions'] ?? 0],
            ['Belum dicatat', $summary['unrecorded_sessions'] ?? 0],
        ];
        $total = $summary['total_sessions'] ?? 0;
        $rows = collect($items)->map(function (array $item) use ($total): string {
            $percentage = $total > 0 ? number_format(($item[1] / $total) * 100, 1) . '%' : '0.0%';

            return sprintf(
                '<div class="flex items-center justify-between gap-4 border-b border-gray-100 py-2"><span class="text-sm text-gray-600">%s</span><span class="text-sm font-semibold text-gray-950">%s <span class="font-normal text-gray-500">(%s)</span></span></div>',
                e($item[0]),
                e((string) $item[1]),
                e($percentage),
            );
        })->implode('');
        $range = $summary['period'] ?? [];
        $rangeText = sprintf(
            '%s s/d %s',
            Carbon::parse((string) ($range['from'] ?? $period->start_date))->format('d/m/Y'),
            Carbon::parse((string) ($range['until'] ?? $period->end_date))->format('d/m/Y'),
        );

        return new HtmlString(sprintf(
            '<div class="space-y-4"><div class="rounded-lg bg-primary-50 p-4"><div class="text-xs text-primary-700">Persentase kehadiran</div><div class="text-2xl font-bold text-primary-900">%s</div><div class="mt-1 text-xs text-primary-700">Hadir + terlambat dibanding total sesi latihan siswa.</div></div><div><div class="mb-2 text-xs font-medium text-gray-500">Periode: %s</div>%s<div class="flex items-center justify-between gap-4 pt-3\"><span class="text-sm font-medium text-gray-700\">Total sesi</span><span class="text-sm font-bold text-gray-950\">%s</span></div></div></div>',
            e($summary['percentage_formatted'] ?? '0.0%'),
            e($rangeText),
            $rows,
            e((string) $total),
        ));
    }

    /** @return array<string, mixed>|null */
    private static function attendanceSummary(array $arguments, TrainingPeriod $period, mixed $dateFrom, mixed $dateUntil): ?array
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return null;
        }

        $from = Carbon::parse($period->start_date->toDateString());
        $until = Carbon::parse($period->end_date->toDateString());

        if (filled($dateFrom)) {
            $selectedFrom = Carbon::parse((string) $dateFrom);
            $from = $selectedFrom->greaterThan($from) ? $selectedFrom : $from;
        }

        if (filled($dateUntil)) {
            $selectedUntil = Carbon::parse((string) $dateUntil);
            $until = $selectedUntil->lessThan($until) ? $selectedUntil : $until;
        }

        if ($from->greaterThan($until)) {
            return null;
        }

        $student = Student::query()
            ->where('tenant_id', $user->tenant_id)
            ->find($arguments['student_id'] ?? null);

        if ($student === null) {
            return null;
        }

        return app(AttendanceSummaryService::class)->student(
            $user,
            $student,
            $from->toDateString(),
            $until->toDateString(),
            period: 'training_period',
            trainingPeriodId: (string) $period->getKey(),
        );
    }

    /** @return array<int, string> */
    private static function dateRangeIndicators(array $data): array
    {
        $from = $data['date_from'] ?? null;
        $until = $data['date_until'] ?? null;

        if (blank($from) && blank($until)) {
            return [];
        }

        return ['Tanggal: ' . ($from ?: 'awal') . ' s/d ' . ($until ?: 'akhir')];
    }

    protected static function recordIsAccessible(Model $record): bool
    {
        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    private static function sessionLabel(TrainingSession $session): string
    {
        return sprintf('%s %s-%s', $session->session_date?->format('d/m/Y'), $session->start_time, $session->end_time);
    }

    private static function sessionStatusLabel(?TrainingSession $session): string
    {
        if (! $session instanceof TrainingSession) {
            return 'Sesi tidak ditemukan';
        }

        if ($session->attendance_closed_at !== null) {
            return 'Absensi ditutup';
        }

        return match ($session->status) {
            TrainingSession::STATUS_COMPLETED => 'Selesai',
            TrainingSession::STATUS_CANCELLED => 'Dibatalkan',
            default => 'Terjadwal',
        };
    }

    private static function sessionStatusColor(?TrainingSession $session): string
    {
        if (! $session instanceof TrainingSession) {
            return 'gray';
        }

        if ($session->attendance_closed_at !== null) {
            return 'warning';
        }

        return match ($session->status) {
            TrainingSession::STATUS_COMPLETED => 'success',
            TrainingSession::STATUS_CANCELLED => 'danger',
            default => 'info',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageStudentAttendances::route('/'),
        ];
    }
}
