<?php

namespace App\Filament\App\Resources\Employees;

use App\Exceptions\PhoneNumberValidationException;
use App\Filament\App\Resources\Employees\Pages\CreateEmployee;
use App\Filament\App\Resources\Roles\RoleResource;
use App\Filament\App\Resources\TenantResource;
use App\Filament\App\Widgets\EmployeeSummaryStats;
use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\EmployeeNumberService;
use App\Services\EmployeeService;
use App\Services\PhoneNumberNormalizer;
use App\Services\PhoneNumberUniqueness;
use App\Support\EmailNormalizer;
use App\Support\EmployeePhotoStorage;
use App\Support\ImageStorage;
use App\Support\StudentValueLabel;
use App\Support\TenantTimezone;
use BackedEnum;
use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;
use Livewire\Component as LivewireComponent;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;
use UnitEnum;

class EmployeeResource extends TenantResource
{
    protected static ?string $model = Employee::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Personel';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Data Official & Pelatih';

    protected static ?string $modelLabel = 'Official & Pelatih';

    protected static ?string $pluralModelLabel = 'Official & Pelatih';

    protected static string $viewPermission = 'employee.view';

    protected static ?string $createPermission = 'employee.create';

    protected static ?string $updatePermission = 'employee.update';

    protected static ?string $deletePermission = 'employee.update';

    protected static array $formFields = [];

    protected static array $tableFields = [];

    protected static array $filters = [];

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::employeeFormComponents());
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select('employees.*')
            ->selectSub(static::employeeRoleGroupQuery(), 'employee_role_group')
            ->with([
                'user:id,tenant_id',
                'user.roles:id,tenant_id,name',
                'coachProfile' => fn (HasOne $query): HasOne => $query
                    ->select(['id', 'employee_id', 'photo_path'])
                    ->withCount([
                        'squadAssignments',
                        'scheduleTemplates',
                        'trainingSessions',
                        'attendanceEntries',
                    ]),
            ])
            ->withCount(['attendanceEntries', 'leaveRequests'])
            ->orderByDesc('employees.created_at')
            ->orderByDesc('employees.id');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('employee_number')->label('Nomor')->searchable()->sortable(),
            TextColumn::make('full_name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('birth_place')->label('Tempat lahir')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('gender')->label('Jenis kelamin')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::gender($state))->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('religion')->label('Agama')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::religion($state)),
            TextColumn::make('role_name')
                ->label('Peran')
                ->state(fn (Employee $record): string => static::roleLabel($record))
                ->badge()
                ->color(fn (string $state): string => $state === 'Belum ditetapkan' ? 'gray' : 'info')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('employment_status')->label('Status')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::employmentStatus($state))->badge(),
            TextColumn::make('deletion_status')
                ->label('Keterangan')
                ->state(fn (Employee $record): ?string => $record->hasRelatedRecords() ? 'Ada data terkait' : null)
                ->badge()
                ->color('warning')
                ->tooltip(fn (Employee $record): ?string => $record->hasRelatedRecords() ? $record->deletionRestrictionMessage() : null)
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('is_active')
                ->label('Status')
                ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                ->badge()
                ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
        ])->recordActions([
            Action::make('editEmployee')
                ->label('Edit')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->iconButton()
                ->tooltip('Edit Official')
                ->url(fn (Employee $record): string => static::getUrl('edit', ['record' => $record]))
                ->visible(fn (Employee $record): bool => static::canEdit($record)),
            Action::make('activate')
                ->label('Aktifkan')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->iconButton()
                ->tooltip('Aktifkan Official')
                ->color('success')
                ->visible(fn (Employee $record): bool => ! $record->is_active && static::canStatus($record, 'employee.activate'))
                ->action(function (Employee $record, LivewireComponent $livewire): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canStatus($record, 'employee.activate'), 403);
                    app(EmployeeService::class)->setActive($user, (string) $record->id, true);
                    Notification::make()->success()->title('Official diaktifkan')->send();
                    $livewire->dispatch('employee-summary-updated');
                }),
            Action::make('deactivate')
                ->label('Nonaktifkan')
                ->icon(Heroicon::OutlinedXCircle)
                ->iconButton()
                ->tooltip('Nonaktifkan Official')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (Employee $record): bool => $record->is_active && static::canStatus($record, 'employee.deactivate'))
                ->action(function (Employee $record, LivewireComponent $livewire): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canStatus($record, 'employee.deactivate'), 403);
                    app(EmployeeService::class)->setActive($user, (string) $record->id, false);
                    Notification::make()->success()->title('Official dinonaktifkan')->send();
                    $livewire->dispatch('employee-summary-updated');
                }),
            DeleteAction::make()
                ->icon(Heroicon::OutlinedTrash)
                ->iconButton()
                ->tooltip(fn (Employee $record): string => static::hasDeletionRestriction($record)
                    ? static::deletionRestrictionMessage($record)
                    : 'Hapus Official')
                ->visible(fn (Employee $record): bool => static::canManageDelete($record))
                ->disabled(fn (Employee $record): bool => ! static::canDelete($record))
                ->before(function (Employee $record, DeleteAction $action): void {
                    if (static::canDelete($record)) {
                        return;
                    }

                    Notification::make()
                        ->warning()
                        ->title('Official tidak dapat dihapus')
                        ->body(static::deletionRestrictionMessage($record))
                        ->send();

                    $action->halt();
                }),
        ])->toolbarActions([
            BulkActionGroup::make([
                BulkAction::make('activateEmployees')
                    ->label('Aktifkan Official/Pelatih terpilih')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->action(function (Collection $records, LivewireComponent $livewire): void {
                        abort_unless(static::allows('employee.activate'), 403);

                        $ids = $records->pluck('id')->filter()->values()->all();
                        Employee::query()
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->whereKey($ids)
                            ->update([
                                'is_active' => true,
                                'employment_status' => 'active',
                            ]);

                        Notification::make()
                            ->success()
                            ->title(count($ids) . ' Official/Pelatih berhasil diaktifkan')
                            ->send();
                        $livewire->dispatch('employee-summary-updated');
                    })
                    ->deselectRecordsAfterCompletion()
                    ->visible(fn (): bool => static::allows('employee.activate')),
                BulkAction::make('deactivateEmployees')
                    ->label('Nonaktifkan Official/Pelatih terpilih')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Collection $records, LivewireComponent $livewire): void {
                        abort_unless(static::allows('employee.deactivate'), 403);

                        $ids = $records->pluck('id')->filter()->values()->all();
                        Employee::query()
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->whereKey($ids)
                            ->update([
                                'is_active' => false,
                                'employment_status' => 'inactive',
                            ]);

                        Notification::make()
                            ->success()
                            ->title(count($ids) . ' Official/Pelatih berhasil dinonaktifkan')
                            ->send();
                        $livewire->dispatch('employee-summary-updated');
                    })
                    ->deselectRecordsAfterCompletion()
                    ->visible(fn (): bool => static::allows('employee.deactivate')),
                BulkAction::make('deleteEmployees')
                    ->label('Hapus Official/Pelatih terpilih')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->requiresConfirmation()
                    ->action(function (Collection $records, LivewireComponent $livewire): void {
                        abort_unless(static::canManageDeleteAny(), 403);

                        $totalRecords = $records
                            ->filter(fn (mixed $record): bool => $record instanceof Employee)
                            ->count();
                        $deletableRecords = $records->filter(
                            fn (mixed $record): bool => $record instanceof Employee && static::canManageDelete($record),
                        );
                        $blockedRecords = $deletableRecords->filter(
                            fn (Employee $record): bool => static::hasDeletionRestriction($record),
                        );
                        $deletedRecords = $deletableRecords->reject(
                            fn (Employee $record): bool => static::hasDeletionRestriction($record),
                        );

                        $deletedRecords->each(fn (Employee $record): mixed => $record->delete());

                        $deletedCount = $deletedRecords->count();
                        $blockedCount = $blockedRecords->count();
                        $notification = Notification::make()
                            ->title("Menghapus {$deletedCount} dari {$totalRecords} Official/Pelatih")
                            ->body($blockedCount > 0 ? "{$blockedCount} Official/Pelatih tidak dapat dihapus." : null);

                        if ($deletedCount > 0) {
                            $notification->success()->send();
                            $livewire->dispatch('employee-summary-updated');

                            return;
                        }

                        $notification->warning()->send();
                    })
                    ->deselectRecordsAfterCompletion()
                    ->visible(fn (): bool => static::canManageDeleteAny()),
            ]),
        ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'inactive' => 'Nonaktif',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'active' => $query->where('employees.is_active', true),
                        'inactive' => $query->where('employees.is_active', false),
                        default => $query,
                    }),
                static::employeeRoleFilter(),
                SelectFilter::make('gender')
                    ->label('Jenis kelamin')
                    ->options(StudentValueLabel::genderOptions()),
                SelectFilter::make('religion')
                    ->label('Agama')
                    ->options(static::religionOptions()),
            ])
            ->groups([static::roleGroup()])
            ->defaultGroup('employee_role_group')
            ->groupingSettingsHidden();
    }

    /**
     * @param  Builder<Employee>  $query
     * @param  array<string, mixed>  $filters
     */
    public static function applyExportFilters(Builder $query, array $filters, User $actor): Builder
    {
        $status = data_get($filters, 'status.value');

        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('employees.is_active', $status === 'active');
        }

        $roleId = data_get($filters, 'employee_role.value');

        if ($roleId === '__unassigned__') {
            $query->whereDoesntHave('user.roles', fn (Builder $roleQuery): Builder => $roleQuery
                ->where('roles.tenant_id', $actor->tenant_id)
                ->where('roles.code', '!=', 'siswa'));
        } elseif (is_string($roleId) && filled($roleId)) {
            $query->whereHas('user.roles', fn (Builder $roleQuery): Builder => $roleQuery
                ->whereKey($roleId)
                ->where('roles.tenant_id', $actor->tenant_id)
                ->where('roles.code', '!=', 'siswa'));
        }

        $gender = data_get($filters, 'gender.value');

        if (is_string($gender) && array_key_exists($gender, StudentValueLabel::genderOptions())) {
            $query->where('employees.gender', $gender);
        }

        $religion = data_get($filters, 'religion.value');

        if (is_string($religion) && array_key_exists($religion, static::religionOptions())) {
            $query->where('employees.religion', $religion);
        }

        return $query;
    }

    /** @return array<string, string> */
    public static function religionOptions(): array
    {
        return [
            'islam' => 'Islam',
            'kristen' => 'Kristen',
            'katolik' => 'Katolik',
            'hindu' => 'Hindu',
            'buddha' => 'Buddha',
            'konghucu' => 'Konghucu',
            'lainnya' => 'Lainnya',
        ];
    }

    protected static function employeeRoleFilter(): SelectFilter
    {
        return SelectFilter::make('employee_role')
            ->label('Peran')
            ->options(fn (): array => Role::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->where('code', '!=', 'siswa')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all() + ['__unassigned__' => 'Belum ditetapkan'])
            ->query(function (Builder $query, array $data): Builder {
                $roleId = $data['value'] ?? null;

                if (blank($roleId)) {
                    return $query;
                }

                $tenantId = auth()->user()?->tenant_id;

                if ($roleId === '__unassigned__') {
                    return $query->whereDoesntHave('user.roles', fn (Builder $roleQuery): Builder => $roleQuery
                        ->where('roles.tenant_id', $tenantId)
                        ->where('roles.code', '!=', 'siswa'));
                }

                return $query->whereHas('user.roles', fn (Builder $roleQuery): Builder => $roleQuery
                    ->whereKey($roleId)
                    ->where('roles.tenant_id', $tenantId)
                    ->where('roles.code', '!=', 'siswa'));
            });
    }

    private static function roleGroup(): Group
    {
        return Group::make('employee_role_group')
            ->label('Peran')
            ->collapsible()
            ->titlePrefixedWithLabel(false)
            ->getTitleFromRecordUsing(fn (Employee $record): string => static::roleLabel($record))
            ->getKeyFromRecordUsing(fn (Employee $record): string => (string) ($record->employee_role_group ?? '__unassigned__'))
            ->scopeQueryByKeyUsing(function (Builder $query, ?string $key): Builder {
                if ($key === '__unassigned__') {
                    return $query->whereDoesntHave('user.roles', fn (Builder $roleQuery): Builder => $roleQuery
                        ->where('roles.tenant_id', auth()->user()?->tenant_id)
                        ->where('roles.code', '!=', 'siswa'));
                }

                $roleIds = array_values(array_unique(explode(',', (string) $key)));
                $tenantId = auth()->user()?->tenant_id;
                $validRoleCount = Role::query()
                    ->where('tenant_id', $tenantId)
                    ->where('code', '!=', 'siswa')
                    ->whereKey($roleIds)
                    ->count();

                if ($roleIds === [] || $validRoleCount !== count($roleIds)) {
                    return $query->whereRaw('1 = 0');
                }

                return $query->whereHas('user.roles', fn (Builder $roleQuery): Builder => $roleQuery
                    ->where('roles.tenant_id', $tenantId)
                    ->where('roles.code', '!=', 'siswa')
                    ->whereKey($roleIds), '=', count($roleIds));
            })
            ->orderQueryUsing(fn (Builder $query, string $direction): Builder => $query
                ->reorder()
                ->orderBy('employee_role_group', $direction)
                ->orderByDesc('employees.created_at')
                ->orderByDesc('employees.id'));
    }

    private static function roleLabel(Employee $employee): string
    {
        return $employee->user?->roles
            ->where('code', '!=', 'siswa')
            ->pluck('name')
            ->sort()
            ->join(', ') ?: 'Belum ditetapkan';
    }

    private static function employeeRoleGroupQuery(): QueryBuilder
    {
        $roleIdsAggregation = match (DB::connection()->getDriverName()) {
            'pgsql' => "string_agg(roles.id::text, ',' ORDER BY roles.id)",
            'mysql', 'mariadb' => "GROUP_CONCAT(roles.id ORDER BY roles.id SEPARATOR ',')",
            default => "GROUP_CONCAT(roles.id, ',')",
        };

        return DB::table('roles')
            ->join('user_roles', 'user_roles.role_id', '=', 'roles.id')
            ->selectRaw($roleIdsAggregation)
            ->whereColumn('roles.tenant_id', 'employees.tenant_id')
            ->whereColumn('user_roles.user_id', 'employees.user_id')
            ->where('roles.code', '!=', 'siswa');
    }

    /** @return array<class-string> */
    public static function getWidgets(): array
    {
        return [EmployeeSummaryStats::class];
    }

    /** @return array<int, Component> */
    public static function employeeFormComponents(bool $includeAccountSetup = false): array
    {
        $accountFields = $includeAccountSetup
            ? [
                Select::make('account_mode')
                    ->label('Pilihan akun')
                    ->options([
                        'assign' => 'Hubungkan akun pengguna yang sudah ada',
                        'create' => 'Buat akun pengguna baru',
                    ])
                    ->default('create')
                    ->native(false)
                    ->live()
                    ->required()
                    ->in(['assign', 'create'])
                    ->validationMessages([
                        'required' => 'Pilihan akun wajib dipilih.',
                        'in' => 'Pilihan akun tidak valid.',
                    ])
                    ->helperText('Akun akan menerima role yang dipilih pada bagian Peran Official.'),
                static::accountField()
                    ->visible(fn (Get $get): bool => $get('account_mode') === 'assign')
                    ->required(fn (Get $get): bool => $get('account_mode') === 'assign')
                    ->validationMessages(['required' => 'Akun pengguna wajib dipilih.']),
                Grid::make(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('account_email')
                            ->label('Email akun')
                            ->placeholder('nama@contoh.com')
                            ->email()
                            ->mutateStateForValidationUsing(fn (?string $state): ?string => EmailNormalizer::normalize($state))
                            ->dehydrateStateUsing(fn (?string $state): ?string => EmailNormalizer::normalize($state))
                            ->required(fn (Get $get): bool => $get('account_mode') === 'create')
                            ->visible(fn (Get $get): bool => $get('account_mode') === 'create')
                            ->maxLength(150)
                            ->unique(
                                User::class,
                                'email',
                                ignoreRecord: false,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('tenant_id', auth()->user()?->tenant_id),
                            )
                            ->validationMessages([
                                'required' => 'Email akun wajib diisi.',
                                'email' => 'Format email akun tidak valid.',
                                'max' => 'Email akun maksimal 150 karakter.',
                                'unique' => 'Email akun sudah digunakan.',
                            ]),
                        TextInput::make('account_password')
                            ->label('Kata sandi akun')
                            ->password()
                            ->revealable()
                            ->required(fn (Get $get): bool => $get('account_mode') === 'create')
                            ->visible(fn (Get $get): bool => $get('account_mode') === 'create')
                            ->minLength(8)
                            ->maxLength(150)
                            ->validationMessages([
                                'required' => 'Kata sandi akun wajib diisi.',
                                'min' => 'Kata sandi akun minimal 8 karakter.',
                                'max' => 'Kata sandi akun maksimal 150 karakter.',
                            ]),
                    ])
                    ->columnSpanFull(),
            ]
            : [
                static::accountField()
                    ->required()
                    ->validationMessages(['required' => 'Akun pengguna wajib dipilih.']),
                TextInput::make('user_email')
                    ->label('Email akun')
                    ->placeholder('nama@contoh.com')
                    ->email()
                    ->nullable()
                    ->maxLength(150)
                    ->mutateStateForValidationUsing(fn (?string $state): ?string => EmailNormalizer::normalize($state))
                    ->dehydrateStateUsing(fn (?string $state): ?string => EmailNormalizer::normalize($state))
                    ->visible(fn (Get $get): bool => filled($get('user_id')))
                    ->unique(
                        User::class,
                        'email',
                        ignorable: fn (Get $get): ?User => User::query()
                            ->where('tenant_id', auth()->user()?->tenant_id)
                            ->find($get('user_id')),
                        ignoreRecord: false,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('tenant_id', auth()->user()?->tenant_id),
                    )
                    ->validationMessages([
                        'email' => 'Format email akun tidak valid.',
                        'max' => 'Email akun maksimal 150 karakter.',
                        'unique' => 'Email akun sudah digunakan.',
                    ]),
                TextInput::make('user_password')
                    ->label('Kata sandi akun')
                    ->password()
                    ->revealable()
                    ->nullable()
                    ->minLength(8)
                    ->maxLength(150)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->visible(fn (Get $get): bool => filled($get('user_id')))
                    ->helperText('Kosongkan jika tidak ingin mengubah kata sandi.')
                    ->validationMessages([
                        'min' => 'Kata sandi akun minimal 8 karakter.',
                        'max' => 'Kata sandi akun maksimal 150 karakter.',
                    ]),
            ];

        return [
            Section::make('Akun dan Peran')
                ->description('Satu langkah untuk menghubungkan atau membuat akun, lalu menetapkan peran Official.')
                ->columnSpanFull()
                ->schema([
                    ...$accountFields,
                    static::roleField(),
                ]),
            Section::make('Data Official')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('employee_number')
                            ->label('Nomor Official')
                            ->readOnly()
                            ->nullable()
                            ->maxLength(50)
                            ->validationMessages([
                                'max' => 'Nomor Official maksimal 50 karakter.',
                            ])
                            ->helperText('Nomor dibuat dari role, 2 digit kode Akademi, dan 4 digit acak. Nomor tersimpan tidak berubah.'),
                        TextInput::make('full_name')
                            ->label('Nama lengkap')
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->required()
                            ->minLength(2)
                            ->maxLength(150)
                            ->validationMessages([
                                'required' => 'Nama lengkap wajib diisi.',
                                'min' => 'Nama lengkap minimal 2 karakter.',
                                'max' => 'Nama lengkap maksimal 150 karakter.',
                            ])
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get): void {
                                if (blank($get('employee_number')) && filled($get('role_id'))) {
                                    $set('employee_number', static::nextEmployeeNumber($get('role_id')));
                                }
                            }),
                        TextInput::make('nik')
                            ->label('NIK')
                            ->nullable()
                            ->inputMode('numeric')
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->rule('digits:16')
                            ->scopedUnique(
                                Employee::class,
                                'nik',
                                ignoreRecord: true,
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('tenant_id', auth()->user()?->tenant_id),
                            )
                            ->validationMessages([
                                'digits' => 'NIK harus terdiri dari 16 digit angka.',
                                'unique' => 'NIK sudah digunakan oleh official lain.',
                            ]),
                        TextInput::make('ktp_number')
                            ->label('No. KTP')
                            ->nullable()
                            ->inputMode('numeric')
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->rule('digits:16')
                            ->scopedUnique(
                                Employee::class,
                                'ktp_number',
                                ignoreRecord: true,
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('tenant_id', auth()->user()?->tenant_id),
                            )
                            ->validationMessages([
                                'digits' => 'No. KTP harus terdiri dari 16 digit angka.',
                                'unique' => 'No. KTP sudah digunakan oleh official lain.',
                            ]),
                        TextInput::make('kta_number')
                            ->label('No. KTA')
                            ->nullable()
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->maxLength(32)
                            ->regex('/^[A-Za-z0-9.\/-]+$/')
                            ->scopedUnique(
                                Employee::class,
                                'kta_number',
                                ignoreRecord: true,
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('tenant_id', auth()->user()?->tenant_id),
                            )
                            ->validationMessages([
                                'max' => 'No. KTA maksimal 32 karakter.',
                                'regex' => 'No. KTA hanya boleh berisi huruf, angka, titik, garis miring, atau tanda hubung.',
                                'unique' => 'No. KTA sudah digunakan oleh official lain.',
                            ]),
                        Select::make('gender')
                            ->label('Jenis kelamin')
                            ->options(StudentValueLabel::genderOptions())
                            ->native(false)
                            ->nullable()
                            ->in(array_keys(StudentValueLabel::genderOptions()))
                            ->validationMessages([
                                'in' => 'Jenis kelamin tidak valid.',
                            ]),
                        Select::make('religion')
                            ->label('Agama')
                            ->options(static::religionOptions())
                            ->native(false)
                            ->nullable()
                            ->in(array_keys(static::religionOptions()))
                            ->validationMessages([
                                'in' => 'Agama tidak valid.',
                            ]),
                        TextInput::make('license_number')
                            ->label('Lisensi Pelatih')
                            ->nullable()
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->maxLength(100)
                            ->unique(
                                CoachProfile::class,
                                'license_number',
                                ignorable: fn (?Employee $record): ?CoachProfile => $record?->coachProfile instanceof CoachProfile
                                    ? $record->coachProfile
                                    : null,
                                ignoreRecord: false,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('tenant_id', auth()->user()?->tenant_id),
                            )
                            ->validationMessages([
                                'max' => 'Lisensi Pelatih maksimal 100 karakter.',
                                'unique' => 'Lisensi Pelatih sudah digunakan oleh pelatih lain.',
                            ])
                            ->visible(fn (Get $get): bool => static::selectedRoleCode($get('role_id')) === 'pelatih'),
                        TextInput::make('phone')
                            ->label('Telepon')
                            ->nullable()
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->maxLength(30)
                            ->rules(fn (TextInput $component): array => [
                                static::validPhoneNumberRule(),
                                static::uniquePhoneNumberRule($component),
                            ])
                            ->validationMessages([
                                'max' => 'Nomor telepon maksimal 30 karakter.',
                            ]),
                        DatePicker::make('birth_date')
                            ->label('Tanggal lahir')
                            ->nullable()
                            ->minDate('1930-01-01')
                            ->maxDate(function (): string {
                                $user = auth()->user();

                                return TenantTimezone::todayForUser($user instanceof User ? $user : null)->toDateString();
                            })
                            ->validationMessages([
                                'date' => 'Format tanggal lahir tidak valid.',
                                'after_or_equal' => 'Tanggal lahir tidak valid.',
                                'before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
                            ]),
                        TextInput::make('birth_place')
                            ->label('Tempat lahir')
                            ->nullable()
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->maxLength(150)
                            ->validationMessages([
                                'max' => 'Tempat lahir maksimal 150 karakter.',
                            ]),
                        DatePicker::make('join_date')
                            ->label('Tanggal bergabung')
                            ->nullable()
                            ->rule(fn (Get $get): Closure => self::joinDateNotBeforeBirthDateRule($get))
                            ->validationMessages([
                                'date' => 'Format tanggal bergabung tidak valid.',
                            ]),
                        static::employmentStatusField(),
                        FileUpload::make('photo_path')
                            ->label('Foto Profile')
                            ->nullable()
                            ->image()
                            ->disk('s3')
                            ->visibility('private')
                            ->previewable(false)
                            ->maxSize(ImageStorage::MAX_SIZE_KB)
                            ->acceptedFileTypes(ImageStorage::acceptedMimeTypes())
                            ->validationMessages([
                                'image' => 'Foto profile harus berupa file gambar.',
                                'max' => 'Ukuran foto profile maksimal 5 MB.',
                                'mimetypes' => 'Format foto profile harus JPG, JPEG, PNG, GIF, atau WEBP.',
                            ])
                            ->helperText(ImageStorage::uploadHelperText())
                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => EmployeePhotoStorage::store($file))
                            ->dehydrateStateUsing(fn (mixed $state): mixed => ImageStorage::guardPath($state, 'employees/photos')),
                        Textarea::make('address')
                            ->label('Alamat')
                            ->nullable()
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->maxLength(1000)
                            ->rows(3)
                            ->validationMessages([
                                'max' => 'Alamat maksimal 1000 karakter.',
                            ])
                            ->columnSpanFull(),
                    ]),
                ]),
        ];
    }

    private static function validPhoneNumberRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || blank($value)) {
                return;
            }

            try {
                $region = str_starts_with(trim($value), '+')
                    ? null
                    : config('phone_registry.default_region');

                app(PhoneNumberNormalizer::class)->normalize($value, $region);
            } catch (PhoneNumberValidationException) {
                $fail('Nomor telepon tidak valid. Periksa kembali format nomor telepon.');
            }
        };
    }

    private static function uniquePhoneNumberRule(TextInput $component): Closure
    {
        $record = $component->getRecord();
        $record = $record instanceof Model ? $record : null;
        $tenantId = auth()->user()?->tenant_id;

        return function (string $attribute, mixed $value, Closure $fail) use ($record, $tenantId): void {
            if (! is_string($value) || blank($value)) {
                return;
            }

            if (app(PhoneNumberUniqueness::class)->hasConflict($value, $tenantId, $record)) {
                $fail('Nomor telepon sudah digunakan identitas lain.');
            }
        };
    }

    private static function joinDateNotBeforeBirthDateRule(Get $get): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get): void {
            $birthDate = $get('birth_date');

            if (blank($value) || blank($birthDate)) {
                return;
            }

            try {
                if (Carbon::parse((string) $value)->startOfDay()->lt(Carbon::parse((string) $birthDate)->startOfDay())) {
                    $fail('Tanggal bergabung tidak boleh sebelum tanggal lahir.');
                }
            } catch (Throwable) {
                // Invalid date syntax is reported by the field's built-in date rule.
            }
        };
    }

    private static function trimString(mixed $state): mixed
    {
        return is_string($state) ? trim($state) : $state;
    }

    private static function nullableTrimmedString(mixed $state): ?string
    {
        if (! is_string($state)) {
            return null;
        }

        $trimmed = trim($state);

        return $trimmed !== '' ? $trimmed : null;
    }

    public static function accountField(): Select
    {
        return Select::make('user_id')
            ->label('Akun pengguna yang sudah ada')
            ->relationship(
                'user',
                'username',
                function (Builder $query, ?Employee $record): Builder {
                    return $query
                        ->where('tenant_id', auth()->user()?->tenant_id)
                        ->where(function (Builder $query) use ($record): void {
                            if ($record?->user_id !== null) {
                                $query->whereHas('employee', fn (Builder $employeeQuery): Builder => $employeeQuery
                                    ->whereKey($record->getKey()));
                            }

                            $availableAccount = fn (Builder $availableQuery): Builder => $availableQuery
                                ->whereDoesntHave('student')
                                ->whereDoesntHave('employee');

                            if ($record?->user_id !== null) {
                                $query->orWhere($availableAccount);

                                return;
                            }

                            $availableAccount($query);
                        });
                },
            )
            ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->username ?: 'Akun pengguna')
            ->searchable(['username', 'email'])
            ->preload()
            ->native(false)
            ->nullable()
            ->live()
            ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set(
                'user_email',
                User::query()->where('tenant_id', auth()->user()?->tenant_id)->whereKey($state)->value('email'),
            ))
            ->helperText('Role Official akan ditetapkan otomatis setelah akun dipilih.');
    }

    public static function employmentStatusField(): Select
    {
        return Select::make('employment_status')
            ->label('Status Official')
            ->options([
                'active' => 'Aktif',
                'inactive' => 'Tidak aktif',
            ])
            ->native(false)
            ->default('active')
            ->required()
            ->in(['active', 'inactive'])
            ->validationMessages([
                'required' => 'Status Official wajib dipilih.',
                'in' => 'Status Official tidak valid.',
            ]);
    }

    public static function roleField(): Select
    {
        return Select::make('role_id')
            ->label('Peran Official')
            ->options(fn (): array => Role::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->whereNotIn('code', ['siswa'])
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->native(false)
            ->searchable()
            ->preload()
            ->live()
            ->required()
            ->rule(fn (?Employee $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                if ($record?->coachProfile !== null && static::selectedRoleCode(is_string($value) ? $value : null) !== 'pelatih') {
                    $fail('Official yang sudah memiliki Profil Coach harus tetap menggunakan peran Pelatih.');
                }
            })
            ->validationMessages([
                'required' => 'Peran Official wajib dipilih.',
                'in' => 'Peran Official tidak valid.',
            ])
            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                if (blank($get('employee_number')) && filled($state)) {
                    $set('employee_number', static::nextEmployeeNumber($state));
                }
            })
            ->createOptionForm(static::roleCreateFormComponents())
            ->createOptionUsing(fn (array $data): string => static::createRoleOption($data))
            ->helperText('Gunakan role Pelatih untuk coach. Staff menggunakan role custom sesuai tugasnya; akses modul diatur kemudian di Peran & Izin. Role Admin juga dapat dipilih.');
    }

    public static function nextEmployeeNumber(?string $roleId = null): string
    {
        $tenantId = auth()->user()?->tenant_id;
        $roleCode = static::selectedRoleCode($roleId) ?? 'official';

        return $tenantId === null
            ? $roleCode . '_' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)
            : app(EmployeeNumberService::class)->nextNumber((string) $tenantId, $roleCode);
    }

    private static function selectedRoleCode(?string $roleId): ?string
    {
        if ($roleId === null) {
            return null;
        }

        return Role::query()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->whereKey($roleId)
            ->value('code');
    }

    /** @return array<int, Component> */
    public static function roleCreateFormComponents(): array
    {
        return [
            TextInput::make('name')
                ->label('Nama Peran')
                ->placeholder('Contoh: Operator Keuangan')
                ->required()
                ->maxLength(150)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('code', RoleResource::codeFromName($state))),
            TextInput::make('code')
                ->label('Role')
                ->placeholder('Terisi otomatis dari Nama Peran')
                ->readOnly()
                ->required()
                ->alphaDash()
                ->maxLength(100)
                ->unique(
                    Role::class,
                    'code',
                    ignoreRecord: false,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('tenant_id', auth()->user()?->tenant_id),
                )
                ->validationMessages(['unique' => 'Role tersebut sudah tersedia. Gunakan nama role lain.']),
        ];
    }

    /** @param array<string, mixed> $data */
    private static function createRoleOption(array $data): string
    {
        $user = auth()->user();
        $name = trim((string) ($data['name'] ?? ''));
        $code = RoleResource::codeFromName($name);

        if (! $user instanceof User || ! ($user->hasRole('admin') || $user->hasPermission('role.create'))) {
            throw ValidationException::withMessages(['name' => 'Anda tidak memiliki izin membuat role baru.']);
        }

        if ($name === '' || $code === '') {
            throw ValidationException::withMessages(['name' => 'Nama peran wajib diisi.']);
        }

        if (in_array($code, ['admin', 'siswa', 'pelatih'], true)) {
            throw ValidationException::withMessages(['name' => 'Role sistem ini tidak dapat dibuat ulang.']);
        }

        if (Role::query()->where('tenant_id', $user->tenant_id)->where('code', $code)->exists()) {
            throw ValidationException::withMessages(['name' => 'Role tersebut sudah ada. Silakan pilih role yang sudah tersedia.']);
        }

        $role = Role::query()->create([
            'tenant_id' => $user->tenant_id,
            'name' => $name,
            'code' => $code,
            'is_system' => false,
        ]);
        $role->permissions()->sync(RoleResource::defaultPermissionIds());

        return (string) $role->getKey();
    }

    private static function canStatus(Employee $record, string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && (string) $record->tenant_id === (string) $user->tenant_id
            && ($user->hasRole('admin') || $user->hasPermission($permission));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof Employee
            && static::canManageDelete($record)
            && ! static::hasDeletionRestriction($record);
    }

    public static function canManageDelete(Model $record): bool
    {
        return $record instanceof Employee && parent::canDelete($record);
    }

    private static function canManageDeleteAny(): bool
    {
        return static::allows('employee.update');
    }

    private static function hasDeletionRestriction(Employee $record): bool
    {
        return $record->hasRelatedRecords() || static::isCurrentUserEmployee($record);
    }

    private static function isCurrentUserEmployee(Employee $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $record->user_id !== null
            && (string) $record->user_id === (string) $user->getKey();
    }

    private static function deletionRestrictionMessage(Employee $record): string
    {
        if (static::isCurrentUserEmployee($record)) {
            return 'Akun yang sedang login tidak dapat dihapus.';
        }

        return $record->deletionRestrictionMessage();
    }
}
