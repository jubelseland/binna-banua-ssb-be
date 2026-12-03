<?php

namespace App\Filament\App\Pages;

use App\Actions\Finance\ApplyScholarshipDiscountToBill;
use App\Filament\App\Resources\Scholarships\ScholarshipResource;
use App\Filament\App\Widgets\ScholarshipStudentSummaryStats;
use App\Models\AgeClass;
use App\Models\Scholarship;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\StudentSquadMembership;
use App\Models\User;
use App\Support\TenantTimezone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class ScholarshipStudents extends SsbListPage implements HasTable
{
    use ExposesTableToWidgets;
    use InteractsWithTable;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string | UnitEnum | null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Penerima Beasiswa';

    protected static ?string $title = 'Penerima Beasiswa';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.app.pages.scholarship-students';

    public ?string $activeTab = null;

    public ?Model $parentRecord = null;

    public static function canAccess(): bool
    {
        return ScholarshipResource::canViewAny();
    }

    /** @return array<class-string> */
    protected function getHeaderWidgets(): array
    {
        return [ScholarshipStudentSummaryStats::class];
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('assignScholarship')
                ->label('Assign Beasiswa')
                ->icon(Heroicon::OutlinedPlus)
                ->schema($this->scholarshipFormComponents())
                ->visible(fn (): bool => static::canManageScholarships())
                ->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canManageScholarships(), 403);
                    abort_unless(Student::query()->where('tenant_id', $user->tenant_id)->whereKey($data['student_id'])->exists(), 404);
                    abort_unless(Scholarship::query()->where('tenant_id', $user->tenant_id)->whereKey($data['scholarship_id'])->where('is_active', true)->exists(), 404);

                    DB::transaction(function () use ($data, $user): void {
                        $assignment = StudentScholarship::query()->create([
                            'tenant_id' => $user->tenant_id,
                            ...$data,
                        ]);

                        app(ApplyScholarshipDiscountToBill::class)->recalculateUnpaidBills($assignment);
                    });

                    Notification::make()->success()->title('Beasiswa ditambahkan')->send();
                }),
            Action::make('exportScholarshipStudents')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('scholarship-students.export', ['filters' => $this->getExportFilters()]), shouldOpenInNewTab: true)
                ->visible(fn (): bool => ScholarshipResource::canViewAny()),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.student_code')->label('Kode siswa')->searchable()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('student.name')->label('Nama siswa')->searchable()->sortable(),
                TextColumn::make('student_age_class')
                    ->label('KU')
                    ->state(fn (StudentScholarship $record): string => $record->student?->squadMemberships->first()?->squad?->ageClass?->name ?? '—')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('student.squadMemberships', fn (Builder $membershipQuery): Builder => $membershipQuery
                        ->where('status', StudentSquadMembership::STATUS_ACTIVE)
                        ->whereHas('squad.ageClass', fn (Builder $ageClassQuery): Builder => $ageClassQuery->where('name', 'like', "%{$search}%")))),
                TextColumn::make('student_squad')
                    ->label('Tim')
                    ->state(fn (StudentScholarship $record): string => $record->student?->squadMemberships->first()?->squad?->name ?? '—')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('student.squadMemberships', fn (Builder $membershipQuery): Builder => $membershipQuery
                        ->where('status', StudentSquadMembership::STATUS_ACTIVE)
                        ->whereHas('squad', fn (Builder $squadQuery): Builder => $squadQuery->where('name', 'like', "%{$search}%")))),
                TextColumn::make('student.nisn')->label('NISN')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('student.nik')->label('NIK')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('scholarship.name')->label('Kategori beasiswa')->badge()->searchable(),
                TextColumn::make('starts_on')->label('Mulai')->date()->sortable(),
                TextColumn::make('ends_on')->label('Selesai')->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('editScholarship')
                    ->label('Ubah')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Ubah beasiswa')
                    ->schema($this->scholarshipFormComponents(includeStudent: false, includeInactiveScholarships: true))
                    ->fillForm(fn (StudentScholarship $record): array => $record->only(['scholarship_id', 'starts_on', 'ends_on', 'is_active', 'notes']))
                    ->visible(fn (StudentScholarship $record): bool => static::canManageScholarships() && (string) $record->tenant_id === (string) auth()->user()?->tenant_id)
                    ->action(function (StudentScholarship $record, array $data): void {
                        abort_unless(static::canManageScholarships(), 403);
                        abort_unless((string) $record->tenant_id === (string) auth()->user()?->tenant_id, 404);
                        abort_unless(Scholarship::query()->where('tenant_id', auth()->user()?->tenant_id)->whereKey($data['scholarship_id'])->exists(), 404);
                        $record->update($data);
                    }),
                Action::make('stopScholarship')
                    ->label('Hentikan')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->iconButton()
                    ->tooltip('Hentikan beasiswa')
                    ->requiresConfirmation()
                    ->visible(fn (StudentScholarship $record): bool => $record->is_active && static::canManageScholarships() && (string) $record->tenant_id === (string) auth()->user()?->tenant_id)
                    ->action(function (StudentScholarship $record): void {
                        $user = auth()->user();
                        abort_unless($user instanceof User && static::canManageScholarships(), 403);
                        abort_unless((string) $record->tenant_id === (string) $user->tenant_id, 404);

                        $record->update([
                            'is_active' => false,
                            'ends_on' => TenantTimezone::todayForUser($user)->toDateString(),
                        ]);

                        Notification::make()->success()->title('Beasiswa dihentikan')->send();
                    }),
            ])
            ->groups([
                Group::make('student.name')
                    ->label('Siswa')
                    ->collapsible()
                    ->titlePrefixedWithLabel(false),
            ])
            ->defaultGroup('student.name')
            ->groupingSettingsHidden()
            ->filters([
                static::dateRangeFilter(),
                SelectFilter::make('scholarship_id')
                    ->label('Kategori beasiswa')
                    ->options(fn (): array => Scholarship::query()
                        ->where('tenant_id', auth()->user()?->tenant_id)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options(['1' => 'Aktif', '0' => 'Tidak aktif']),
                static::ageClassFilter(),
                static::squadFilter(),
            ]);
    }

    public static function ageClassFilter(): SelectFilter
    {
        return SelectFilter::make('age_class_id')
            ->label('Kelompok usia saat ini')
            ->options(fn (): array => AgeClass::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->whereHas('squads.memberships', fn (Builder $membershipQuery): Builder => $membershipQuery
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->where('status', StudentSquadMembership::STATUS_ACTIVE))
                ->orderBy('age')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->preload()
            ->query(fn (Builder $query, array $data): Builder => static::applyAgeClassFilter($query, $data['value'] ?? null));
    }

    public static function squadFilter(): SelectFilter
    {
        return SelectFilter::make('squad_id')
            ->label('Tim siswa saat ini')
            ->options(fn (): array => Squad::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->whereHas('memberships', fn (Builder $membershipQuery): Builder => $membershipQuery
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->where('status', StudentSquadMembership::STATUS_ACTIVE))
                ->with('ageClass:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'age_class_id'])
                ->mapWithKeys(fn (Squad $squad): array => [
                    $squad->getKey() => $squad->ageClass === null ? $squad->name : "{$squad->name} — {$squad->ageClass->name}",
                ])
                ->all())
            ->searchable()
            ->preload()
            ->query(fn (Builder $query, array $data): Builder => static::applySquadFilter($query, $data['value'] ?? null));
    }

    public static function applyAgeClassFilter(Builder $query, ?string $ageClassId): Builder
    {
        if (blank($ageClassId)) {
            return $query;
        }

        return $query->whereHas('student.squadMemberships', fn (Builder $membershipQuery): Builder => $membershipQuery
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->where('status', StudentSquadMembership::STATUS_ACTIVE)
            ->whereHas('squad', fn (Builder $squadQuery): Builder => $squadQuery
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->where('age_class_id', $ageClassId)));
    }

    public static function applySquadFilter(Builder $query, ?string $squadId): Builder
    {
        if (blank($squadId)) {
            return $query;
        }

        return $query->whereHas('student.squadMemberships', fn (Builder $membershipQuery): Builder => $membershipQuery
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->where('status', StudentSquadMembership::STATUS_ACTIVE)
            ->where('squad_id', $squadId)
            ->whereHas('squad', fn (Builder $squadQuery): Builder => $squadQuery
                ->where('tenant_id', auth()->user()?->tenant_id)));
    }

    public static function dateRangeFilter(): Filter
    {
        return Filter::make('date_range')
            ->label('Rentang masa beasiswa')
            ->schema([
                DatePicker::make('date_from')
                    ->label('Dari tanggal')
                    ->native(false)
                    ->validationMessages([
                        'date' => 'Format tanggal dari tidak valid.',
                    ]),
                DatePicker::make('date_until')
                    ->label('Sampai tanggal')
                    ->native(false)
                    ->afterOrEqual('date_from')
                    ->validationMessages([
                        'date' => 'Format tanggal sampai tidak valid.',
                        'after_or_equal' => 'Tanggal sampai harus sama dengan atau setelah tanggal dari.',
                    ]),
            ])
            ->columns(1)
            ->query(fn (Builder $query, array $data): Builder => static::applyDateRangeFilter($query, $data))
            ->indicateUsing(fn (array $data): array => static::dateRangeIndicators($data));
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
            fn (Builder $scholarshipQuery): Builder => $scholarshipQuery
                ->when(filled($dateFrom), fn (Builder $query): Builder => $query->where(function (Builder $rangeQuery) use ($dateFrom): Builder {
                    return $rangeQuery->whereNull('ends_on')->orWhereDate('ends_on', '>=', $dateFrom);
                }))
                ->when(filled($dateUntil), fn (Builder $query): Builder => $query->whereDate('starts_on', '<=', $dateUntil)),
        );
    }

    protected function getTableQuery(): Builder
    {
        $user = auth()->user();

        return StudentScholarship::query()
            ->where('student_scholarships.tenant_id', $user instanceof User ? $user->tenant_id : '__no_tenant__')
            ->with([
                'student:id,student_code,name,nisn,nik',
                'student.squadMemberships' => fn (HasMany $membershipQuery): HasMany => $membershipQuery
                    ->active()
                    ->orderByDesc('starts_at')
                    ->orderByDesc('id')
                    ->with(['squad:id,name,age_class_id', 'squad.ageClass:id,name']),
                'scholarship:id,name,discount_type,discount_value',
            ])
            ->orderByDesc('student_scholarships.is_active')
            ->orderByDesc('student_scholarships.starts_on')
            ->orderByDesc('student_scholarships.id');
    }

    /** @return array<string, array<string, mixed>> */
    protected function getExportFilters(): array
    {
        $filters = [];
        $dateRange = data_get($this->tableFilters, 'date_range');

        if (is_array($dateRange) && (filled($dateRange['date_from'] ?? null) || filled($dateRange['date_until'] ?? null))) {
            $filters['date_range'] = [
                'date_from' => $dateRange['date_from'] ?? null,
                'date_until' => $dateRange['date_until'] ?? null,
            ];
        }

        foreach (['scholarship_id', 'is_active', 'age_class_id', 'squad_id'] as $filter) {
            $value = data_get($this->tableFilters, "{$filter}.value");

            if (filled($value)) {
                $filters[$filter] = ['value' => $value];
            }
        }

        return $filters;
    }

    /** @return array<int, string> */
    private static function dateRangeIndicators(array $data): array
    {
        $from = $data['date_from'] ?? null;
        $until = $data['date_until'] ?? null;

        if (blank($from) && blank($until)) {
            return [];
        }

        return ['Masa: ' . ($from ?: 'awal') . ' s/d ' . ($until ?: 'akhir')];
    }

    /** @return array<int, Component> */
    private function scholarshipFormComponents(bool $includeStudent = true, bool $includeInactiveScholarships = false): array
    {
        $components = [];
        $user = auth()->user();

        if ($includeStudent) {
            $components[] = Select::make('student_id')
                ->label('Siswa')
                ->options(fn (): array => $user instanceof User ? static::studentOptions($user) : [])
                ->searchable()
                ->preload()
                ->required()
                ->getSearchResultsUsing(function (string $search) use ($user): array {
                    if (! $user instanceof User) {
                        return [];
                    }

                    return static::studentOptions($user, $search);
                })
                ->getOptionLabelUsing(function (string $value) use ($user): ?string {
                    if (! $user instanceof User) {
                        return null;
                    }

                    $student = Student::query()
                        ->where('tenant_id', $user->tenant_id)
                        ->whereKey($value)
                        ->with(['squadMemberships' => fn (HasMany $membershipQuery): HasMany => $membershipQuery
                            ->active()
                            ->orderByDesc('starts_at')
                            ->orderByDesc('id')
                            ->with(['squad:id,name,age_class_id', 'squad.ageClass:id,name'])])
                        ->first();

                    return $student instanceof Student ? static::studentOptionLabel($student) : null;
                })
                ->validationMessages([
                    'required' => 'Siswa wajib dipilih.',
                ]);
        }

        $components[] = Select::make('scholarship_id')
            ->label('Beasiswa')
            ->options(fn (): array => Scholarship::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->when(! $includeInactiveScholarships, fn (Builder $query): Builder => $query->where('is_active', true))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->preload()
            ->required()
            ->validationMessages([
                'required' => 'Beasiswa wajib dipilih.',
            ]);
        $components[] = DatePicker::make('starts_on')
            ->label('Mulai')
            ->default(fn (): string => TenantTimezone::todayForUser(auth()->user())->toDateString())
            ->required()
            ->validationMessages([
                'required' => 'Tanggal mulai wajib diisi.',
                'date' => 'Format tanggal mulai tidak valid.',
            ]);
        $components[] = DatePicker::make('ends_on')
            ->label('Selesai')
            ->nullable()
            ->afterOrEqual('starts_on')
            ->validationMessages([
                'date' => 'Format tanggal selesai tidak valid.',
                'after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            ]);
        $components[] = Toggle::make('is_active')->label('Aktif')->default(true);
        $components[] = Textarea::make('notes')
            ->label('Catatan')
            ->nullable()
            ->mutateStateForValidationUsing(fn (mixed $state): mixed => is_string($state) ? trim($state) : $state)
            ->dehydrateStateUsing(fn (mixed $state): ?string => is_string($state) && trim($state) !== '' ? trim($state) : null)
            ->maxLength(1000)
            ->rows(3)
            ->validationMessages([
                'max' => 'Catatan maksimal 1000 karakter.',
            ]);

        return $components;
    }

    private static function studentOptionLabel(Student $student): string
    {
        $membership = $student->squadMemberships->first();
        $team = $membership?->squad?->name ?? 'Tim belum diatur';
        $ageClass = $membership?->squad?->ageClass?->name ?? 'KU belum diatur';

        return "{$student->name} — {$team} — {$ageClass}";
    }

    /** @return array<string, string> */
    private static function studentOptions(User $user, ?string $search = null): array
    {
        return Student::query()
            ->where('tenant_id', $user->tenant_id)
            ->when(filled($search), fn (Builder $query): Builder => $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('student_code', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%");
            }))
            ->with(['squadMemberships' => fn (HasMany $membershipQuery): HasMany => $membershipQuery
                ->active()
                ->orderByDesc('starts_at')
                ->orderByDesc('id')
                ->with(['squad:id,name,age_class_id', 'squad.ageClass:id,name'])])
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'tenant_id', 'name', 'student_code', 'nisn'])
            ->mapWithKeys(fn (Student $student): array => [(string) $student->getKey() => static::studentOptionLabel($student)])
            ->all();
    }

    private static function canManageScholarships(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('admin') || $user->hasPermission('scholarship.manage'));
    }
}
