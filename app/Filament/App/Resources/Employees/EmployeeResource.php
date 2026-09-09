<?php

namespace App\Filament\App\Resources\Employees;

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
use App\Support\StudentValueLabel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;
use Livewire\Component as LivewireComponent;
use UnitEnum;

class EmployeeResource extends TenantResource
{
    protected static ?string $model = Employee::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string | UnitEnum | null $navigationGroup = 'Personel';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Data Pegawai & Pelatih';

    protected static ?string $modelLabel = 'Pegawai & Pelatih';

    protected static ?string $pluralModelLabel = 'Pegawai & Pelatih';

    protected static string $viewPermission = 'employee.view';

    protected static ?string $createPermission = 'employee.create';

    protected static ?string $updatePermission = 'employee.update';

    protected static array $formFields = [];

    protected static array $tableFields = [];

    protected static array $filters = [];

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::employeeFormComponents());
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('employee_number')->label('Nomor')->searchable()->sortable(),
            TextColumn::make('full_name')->label('Nama')->searchable()->sortable(),
            TextColumn::make('role_name')
                ->label('Peran')
                ->state(fn (Employee $record): string => $record->user?->roles()->pluck('name')->join(', ') ?: 'Belum ditetapkan')
                ->badge()
                ->color(fn (string $state): string => $state === 'Belum ditetapkan' ? 'gray' : 'info'),
            TextColumn::make('employment_status')->label('Status')->formatStateUsing(fn (?string $state): ?string => StudentValueLabel::employmentStatus($state))->badge(),
            IconColumn::make('is_active')->label('Aktif')->boolean(),
        ])->recordActions([
            Action::make('editEmployee')
                ->label('Edit')
                ->schema(static::employeeFormComponents())
                ->fillForm(fn (Employee $record): array => [
                    ...$record->only(['user_id', 'employee_number', 'full_name', 'phone', 'address', 'birth_date', 'join_date', 'employment_status']),
                    'role_id' => $record->user?->roles()->whereNotIn('roles.code', ['admin', 'siswa'])->value('roles.id'),
                    'nik' => $record->nik,
                    'ktp_number' => $record->ktp_number,
                    'kta_number' => $record->kta_number,
                    'license_number' => $record->coachProfile?->license_number,
                ])
                ->visible(fn (Employee $record): bool => static::canEdit($record))
                ->action(function (Employee $record, array $data, LivewireComponent $livewire): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canEdit($record), 403);
                    $roleId = (string) ($data['role_id'] ?? '');
                    unset($data['role_id']);
                    $employee = app(EmployeeService::class)->update($user, (string) $record->id, $data);
                    app(EmployeeService::class)->setRole($user, $employee, $roleId);
                    $roleCode = (string) Role::query()->where('tenant_id', $user->tenant_id)->whereKey($roleId)->value('code');
                    if ($roleCode === 'pelatih') {
                        CoachProfile::query()->updateOrCreate(
                            ['tenant_id' => $user->tenant_id, 'employee_id' => $employee->getKey()],
                            ['license_number' => filled($data['license_number'] ?? null) ? trim((string) $data['license_number']) : null],
                        );
                    }
                    Notification::make()->success()->title('Pegawai diperbarui')->send();
                    $livewire->dispatch('employee-summary-updated');
                }),
            Action::make('activate')
                ->label('Aktifkan')
                ->color('success')
                ->visible(fn (Employee $record): bool => ! $record->is_active && static::canStatus($record, 'employee.activate'))
                ->action(function (Employee $record, LivewireComponent $livewire): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canStatus($record, 'employee.activate'), 403);
                    app(EmployeeService::class)->setActive($user, (string) $record->id, true);
                    Notification::make()->success()->title('Pegawai diaktifkan')->send();
                    $livewire->dispatch('employee-summary-updated');
                }),
            Action::make('deactivate')
                ->label('Nonaktifkan')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (Employee $record): bool => $record->is_active && static::canStatus($record, 'employee.deactivate'))
                ->action(function (Employee $record, LivewireComponent $livewire): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User && static::canStatus($record, 'employee.deactivate'), 403);
                    app(EmployeeService::class)->setActive($user, (string) $record->id, false);
                    Notification::make()->success()->title('Pegawai dinonaktifkan')->send();
                    $livewire->dispatch('employee-summary-updated');
                }),
        ]);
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
                    ->helperText('Akun akan menerima role yang dipilih pada bagian Peran Pegawai.'),
                static::accountField()
                    ->visible(fn (Get $get): bool => $get('account_mode') === 'assign')
                    ->required(fn (Get $get): bool => $get('account_mode') === 'assign'),
                Grid::make(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('account_email')
                            ->label('Email akun')
                            ->placeholder('nama@contoh.com')
                            ->email()
                            ->required(fn (Get $get): bool => $get('account_mode') === 'create')
                            ->visible(fn (Get $get): bool => $get('account_mode') === 'create')
                            ->maxLength(150)
                            ->unique(
                                User::class,
                                'email',
                                ignoreRecord: false,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('tenant_id', auth()->user()?->tenant_id),
                            )
                            ->validationMessages(['unique' => 'Email akun sudah digunakan.']),
                        TextInput::make('account_password')
                            ->label('Kata sandi akun')
                            ->password()
                            ->revealable()
                            ->required(fn (Get $get): bool => $get('account_mode') === 'create')
                            ->visible(fn (Get $get): bool => $get('account_mode') === 'create')
                            ->minLength(8)
                            ->maxLength(150),
                    ])
                    ->columnSpanFull(),
            ]
            : [static::accountField()];

        return [
            Section::make('Akun dan Peran')
                ->description('Satu langkah untuk menghubungkan atau membuat akun, lalu menetapkan peran pegawai.')
                ->columnSpanFull()
                ->schema([
                    ...$accountFields,
                    static::roleField(),
                ]),
            Section::make('Data Pegawai')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('employee_number')
                            ->label('Nomor Pegawai')
                            ->readOnly()
                            ->maxLength(50)
                            ->helperText('Nomor dibuat otomatis dari nama dengan suffix angka acak 6 digit dan tidak dapat diubah manual.'),
                        TextInput::make('full_name')
                            ->label('Nama lengkap')
                            ->required()
                            ->maxLength(150)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                if (blank($get('employee_number'))) {
                                    $set('employee_number', static::nextEmployeeNumber($state));
                                }
                            }),
                        TextInput::make('nik')->label('NIK')->maxLength(32)->nullable(),
                        TextInput::make('ktp_number')->label('No. KTP')->maxLength(32)->nullable(),
                        TextInput::make('kta_number')->label('No. KTA')->maxLength(32)->nullable(),
                        TextInput::make('license_number')
                            ->label('Lisensi Pelatih')
                            ->maxLength(100)
                            ->nullable()
                            ->visible(fn (Get $get): bool => static::selectedRoleCode($get('role_id')) === 'pelatih'),
                        TextInput::make('phone')->label('Telepon')->maxLength(30),
                        DatePicker::make('birth_date')->label('Tanggal lahir')->nullable(),
                        DatePicker::make('join_date')->label('Tanggal bergabung')->nullable(),
                        static::employmentStatusField(),
                        Textarea::make('address')->label('Alamat')->rows(3)->columnSpanFull(),
                    ]),
                ]),
        ];
    }

    public static function accountField(): Select
    {
        return Select::make('user_id')
            ->label('Akun pengguna yang sudah ada')
            ->relationship(
                'user',
                'email',
                fn (Builder $query, ?Employee $record): Builder => $query
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->whereDoesntHave('student')
                    ->whereNotExists(function (QueryBuilder $roleQuery): void {
                        $roleQuery
                            ->selectRaw('1')
                            ->from('user_roles')
                            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                            ->whereColumn('user_roles.user_id', 'users.id')
                            ->where('roles.tenant_id', auth()->user()?->tenant_id)
                            ->where('roles.code', 'admin');
                    })
                    ->where(function (Builder $query) use ($record): void {
                        $query->whereDoesntHave('employee');

                        if ($record?->user_id !== null) {
                            $query->orWhereHas('employee', fn (Builder $employeeQuery): Builder => $employeeQuery
                                ->whereKey($record->getKey()));
                        }
                    }),
            )
            ->searchable()
            ->preload()
            ->native(false)
            ->nullable()
            ->helperText('Role pegawai akan ditetapkan otomatis setelah akun dipilih.');
    }

    public static function employmentStatusField(): Select
    {
        return Select::make('employment_status')
            ->label('Status kepegawaian')
            ->options([
                'active' => 'Aktif',
                'inactive' => 'Tidak aktif',
            ])
            ->native(false)
            ->default('active')
            ->required();
    }

    public static function roleField(): Select
    {
        return Select::make('role_id')
            ->label('Peran Pegawai')
            ->options(fn (): array => Role::query()
                ->where('tenant_id', auth()->user()?->tenant_id)
                ->whereNotIn('code', ['admin', 'siswa'])
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->native(false)
            ->searchable()
            ->preload()
            ->live()
            ->required()
            ->validationMessages(['required' => 'Peran pegawai wajib dipilih.'])
            ->createOptionForm(static::roleCreateFormComponents())
            ->createOptionUsing(fn (array $data): string => static::createRoleOption($data))
            ->helperText('Gunakan role Pelatih untuk coach. Staff menggunakan role custom sesuai tugasnya; akses modul diatur kemudian di Peran & Izin.');
    }

    public static function nextEmployeeNumber(?string $employeeName = null): string
    {
        $tenantId = auth()->user()?->tenant_id;

        return $tenantId === null
            ? 'employee_' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)
            : app(EmployeeNumberService::class)->nextNumber((string) $tenantId, $employeeName);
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

        return (string) Role::query()->create([
            'tenant_id' => $user->tenant_id,
            'name' => $name,
            'code' => $code,
            'is_system' => false,
        ])->getKey();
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
        ];
    }
}
