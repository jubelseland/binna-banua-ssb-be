<?php

namespace App\Filament\App\Resources\Students\Schemas;

use App\Exceptions\PhoneNumberValidationException;
use App\Models\Student;
use App\Models\User;
use App\Services\PhoneNumberNormalizer;
use App\Services\PhoneNumberUniqueness;
use App\Support\EmailNormalizer;
use App\Support\ImageStorage;
use App\Support\StudentPhotoStorage;
use App\Support\TenantTimezone;
use Carbon\Carbon;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rules\Unique;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class StudentForm
{
    public static function configure(Schema $schema, bool $includeAccountSetup = false, bool $allowAccountEmailEdit = false): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Siswa')
                    ->schema([
                        Grid::make(1)->schema([
                            TextInput::make('name')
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
                                ]),
                            DatePicker::make('birth_date')
                                ->label('Tanggal lahir')
                                ->minDate('1930-01-01')
                                ->maxDate(fn (): string => TenantTimezone::todayForUser(auth()->user())->toDateString())
                                ->required()
                                ->validationMessages([
                                    'required' => 'Tanggal lahir wajib diisi.',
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
                            TextInput::make('nik')
                                ->label('NIK')
                                ->nullable()
                                ->inputMode('numeric')
                                ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                                ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                                ->rule('digits:16')
                                ->scopedUnique(
                                    Student::class,
                                    'nik',
                                    ignoreRecord: true,
                                    modifyQueryUsing: fn (Builder $query): Builder => $query->where('tenant_id', auth()->user()?->tenant_id),
                                )
                                ->validationMessages([
                                    'digits' => 'NIK harus terdiri dari 16 digit angka.',
                                    'unique' => 'NIK sudah digunakan oleh siswa lain.',
                                ]),
                            Select::make('nationality')
                                ->label('Kewarganegaraan')
                                ->options(Student::nationalityOptions())
                                ->default(Student::NATIONALITY_WNI)
                                ->required()
                                ->in(array_keys(Student::nationalityOptions()))
                                ->validationMessages([
                                    'required' => 'Kewarganegaraan wajib dipilih.',
                                    'in' => 'Kewarganegaraan tidak valid.',
                                ]),
                            TextInput::make('nisn')
                                ->label('NISN')
                                ->nullable()
                                ->inputMode('numeric')
                                ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                                ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                                ->rule('digits:10')
                                ->scopedUnique(
                                    Student::class,
                                    'nisn',
                                    ignoreRecord: true,
                                    modifyQueryUsing: fn (Builder $query): Builder => $query->where('tenant_id', auth()->user()?->tenant_id),
                                )
                                ->validationMessages([
                                    'digits' => 'NISN harus terdiri dari 10 digit angka.',
                                    'unique' => 'NISN sudah digunakan oleh siswa lain.',
                                ]),
                            Select::make('gender')
                                ->label('Jenis kelamin')
                                ->options([
                                    'male' => 'Laki-laki',
                                    'female' => 'Perempuan',
                                ])
                                ->nullable()
                                ->in(['male', 'female'])
                                ->validationMessages([
                                    'in' => 'Jenis kelamin tidak valid.',
                                ]),
                            Select::make('religion')
                                ->label('Agama')
                                ->options([
                                    'islam' => 'Islam',
                                    'kristen' => 'Kristen',
                                    'katolik' => 'Katolik',
                                    'hindu' => 'Hindu',
                                    'buddha' => 'Buddha',
                                    'konghucu' => 'Konghucu',
                                    'lainnya' => 'Lainnya',
                                ])
                                ->nullable()
                                ->in(['islam', 'kristen', 'katolik', 'hindu', 'buddha', 'konghucu', 'lainnya'])
                                ->validationMessages([
                                    'in' => 'Agama tidak valid.',
                                ]),
                        ]),
                        TextInput::make('phone')
                            ->label('No. telepon')
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->required()
                            ->maxLength(30)
                            ->rules(fn (TextInput $component): array => [
                                self::validPhoneNumberRule(),
                                self::uniquePhoneNumberRule($component),
                            ])
                            ->validationMessages([
                                'required' => 'No. telepon wajib diisi.',
                                'max' => 'No. telepon maksimal 30 karakter.',
                            ])
                            ->helperText('Contoh: 081234567890 atau +6281234567890.'),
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
                        FileUpload::make('photo_path')
                            ->label('Foto siswa')
                            ->nullable()
                            ->image()
                            ->previewable(false)
                            ->disk('s3')
                            ->visibility('private')
                            ->maxSize(ImageStorage::MAX_SIZE_KB)
                            ->acceptedFileTypes(ImageStorage::acceptedMimeTypes())
                            ->validationMessages([
                                'image' => 'Foto siswa harus berupa file gambar.',
                                'max' => 'Ukuran foto siswa maksimal 5 MB.',
                                'mimetypes' => 'Format foto siswa harus JPG, JPEG, PNG, GIF, atau WEBP.',
                            ])
                            ->helperText('Kosongkan jika tidak ingin mengubah foto. Foto akan dikompres ke WebP otomatis. ' . ImageStorage::uploadHelperText())
                            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, ?Student $record): string {
                                $newPhotoPath = StudentPhotoStorage::store($file);

                                return $newPhotoPath;
                            })
                            ->dehydrateStateUsing(fn (mixed $state): mixed => ImageStorage::guardPath($state, 'students/photos'))
                            ->columnSpanFull(),

                        Grid::make(1)->schema([
                            DatePicker::make('join_date')
                                ->label('Tanggal bergabung')
                                ->nullable()
                                ->rule(fn (Get $get): Closure => self::joinDateNotBeforeBirthDateRule($get))
                                ->validationMessages([
                                    'date' => 'Format tanggal bergabung tidak valid.',
                                ]),
                            Select::make('registration_status')
                                ->label('Status pendaftaran')
                                ->options([
                                    'draft' => 'Draf',
                                    'submitted' => 'Diajukan',
                                    'under_review' => 'Sedang ditinjau',
                                    'accepted' => 'Diterima',
                                    'rejected' => 'Ditolak',
                                    'waitlisted' => 'Daftar tunggu',
                                ])
                                ->default('submitted')
                                ->required()
                                ->in(['draft', 'submitted', 'under_review', 'accepted', 'rejected', 'waitlisted'])
                                ->validationMessages([
                                    'required' => 'Status pendaftaran wajib dipilih.',
                                    'in' => 'Status pendaftaran tidak valid.',
                                ]),
                            Select::make('player_status')
                                ->label('Status pemain')
                                ->options([
                                    'pending' => 'Menunggu',
                                    'active' => 'Aktif',
                                    'inactive' => 'Tidak aktif',
                                    'alumni' => 'Alumni',
                                ])
                                ->default('pending')
                                ->required()
                                ->in(['pending', 'active', 'inactive', 'alumni'])
                                ->validationMessages([
                                    'required' => 'Status pemain wajib dipilih.',
                                    'in' => 'Status pemain tidak valid.',
                                ]),
                        ]),
                        Textarea::make('registration_notes')
                            ->label('Catatan pendaftaran')
                            ->nullable()
                            ->mutateStateForValidationUsing(fn (mixed $state): mixed => self::trimString($state))
                            ->dehydrateStateUsing(fn (mixed $state): ?string => self::nullableTrimmedString($state))
                            ->maxLength(1000)
                            ->rows(3)
                            ->validationMessages([
                                'max' => 'Catatan pendaftaran maksimal 1000 karakter.',
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                ...($includeAccountSetup ? [
                    Section::make('Akun Pengguna')
                        ->description('Opsional. Akun dapat dibuat sekarang atau dihubungkan dengan akun siswa yang sudah tersedia.')
                        ->schema(self::accountSetupFields($allowAccountEmailEdit))
                        ->columnSpanFull(),
                ] : [
                    Section::make('Akun')
                        ->description('Akun siswa yang terhubung dengan profil ini.')
                        ->schema([self::accountField()])
                        ->columnSpanFull(),
                ]),
            ]);
    }

    public static function configureForCreate(Schema $schema): Schema
    {
        return self::configure($schema, true);
    }

    public static function configureForEdit(Schema $schema): Schema
    {
        return self::configure($schema, true, true);
    }

    /** @return array<int, Component> */
    private static function accountSetupFields(bool $allowAccountEmailEdit = false): array
    {
        return [
            Select::make('account_mode')
                ->label('Pilihan akun')
                ->options([
                    'none' => 'Simpan tanpa akun pengguna',
                    'assign' => 'Hubungkan akun siswa yang sudah ada',
                    'create' => 'Buat akun pengguna baru',
                ])
                ->default('none')
                ->live()
                ->required()
                ->in(['none', 'assign', 'create'])
                ->validationMessages([
                    'required' => 'Pilihan akun wajib dipilih.',
                    'in' => 'Pilihan akun tidak valid.',
                ])
                ->helperText('Role siswa ditetapkan otomatis jika Anda memilih atau membuat akun.'),
            self::accountField()
                ->label('Akun siswa yang sudah ada')
                ->visible(fn (Get $get): bool => $get('account_mode') === 'assign')
                ->required(fn (Get $get): bool => $get('account_mode') === 'assign')
                ->validationMessages(['required' => 'Akun siswa wajib dipilih.']),
            Grid::make(1)
                ->schema([
                    TextInput::make('account_email')
                        ->label('Email akun')
                        ->placeholder('nama@contoh.com')
                        ->email()
                        ->nullable()
                        ->mutateStateForValidationUsing(fn (?string $state): ?string => EmailNormalizer::normalize($state))
                        ->dehydrateStateUsing(fn (?string $state): ?string => EmailNormalizer::normalize($state))
                        ->visible(fn (Get $get): bool => $get('account_mode') === 'create')
                        ->maxLength(150)
                        ->unique(
                            User::class,
                            'email',
                            ignoreRecord: false,
                            modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('tenant_id', auth()->user()?->tenant_id),
                        )
                        ->validationMessages([
                            'email' => 'Format email akun tidak valid.',
                            'max' => 'Email akun maksimal 150 karakter.',
                            'unique' => 'Email akun sudah digunakan.',
                        ]),
                    TextInput::make('account_password')
                        ->label('Kata sandi akun (opsional)')
                        ->password()
                        ->revealable()
                        ->nullable()
                        ->visible(fn (Get $get): bool => $get('account_mode') === 'create')
                        ->helperText('Jika dikosongkan, sistem memakai tanggal lahir dengan format DDMMYY.')
                        ->minLength(6)
                        ->maxLength(150)
                        ->validationMessages([
                            'min' => 'Kata sandi akun minimal 6 karakter.',
                            'max' => 'Kata sandi akun maksimal 150 karakter.',
                        ]),
                    ...($allowAccountEmailEdit ? [
                        TextInput::make('user_email')
                            ->label('Email akun siswa')
                            ->placeholder('nama@contoh.com')
                            ->email()
                            ->nullable()
                            ->maxLength(150)
                            ->mutateStateForValidationUsing(fn (?string $state): ?string => EmailNormalizer::normalize($state))
                            ->dehydrateStateUsing(fn (?string $state): ?string => EmailNormalizer::normalize($state))
                            ->visible(fn (Get $get): bool => $get('account_mode') === 'assign' && filled($get('user_id')))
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
                            ->visible(fn (Get $get): bool => $get('account_mode') === 'assign' && filled($get('user_id')))
                            ->helperText('Kosongkan jika tidak ingin mengubah kata sandi.')
                            ->validationMessages([
                                'min' => 'Kata sandi akun minimal 8 karakter.',
                                'max' => 'Kata sandi akun maksimal 150 karakter.',
                            ]),
                    ] : []),
                ])
                ->columnSpanFull(),
        ];
    }

    public static function accountField(): Select
    {
        return Select::make('user_id')
            ->label('Akun siswa')
            ->relationship(
                'user',
                'username',
                function (Builder $query, ?Student $record): Builder {
                    $tenantId = auth()->user()?->tenant_id;

                    return $query
                        ->where('tenant_id', $tenantId)
                        ->where(function (Builder $query) use ($record, $tenantId): void {
                            if ($record?->user_id !== null) {
                                $query->whereHas('student', fn (Builder $studentQuery): Builder => $studentQuery
                                    ->whereKey($record->getKey()));
                            }

                            $availableAccount = fn (Builder $availableQuery): Builder => $availableQuery
                                ->whereDoesntHave('student')
                                ->whereDoesntHave('employee')
                                ->whereExists(function (QueryBuilder $roleQuery) use ($tenantId): void {
                                    $roleQuery
                                        ->selectRaw('1')
                                        ->from('user_roles')
                                        ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                                        ->whereColumn('user_roles.user_id', 'users.id')
                                        ->where('roles.tenant_id', $tenantId)
                                        ->where('roles.code', 'siswa');
                                })
                                ->whereNotExists(function (QueryBuilder $roleQuery) use ($tenantId): void {
                                    $roleQuery
                                        ->selectRaw('1')
                                        ->from('user_roles')
                                        ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                                        ->whereColumn('user_roles.user_id', 'users.id')
                                        ->where('roles.tenant_id', $tenantId)
                                        ->where('roles.code', 'admin');
                                });

                            if ($record?->user_id !== null) {
                                $query->orWhere($availableAccount);

                                return;
                            }

                            $availableAccount($query);
                        });
                },
            )
            ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->username ?: 'Akun siswa')
            ->searchable(['username', 'email'])
            ->preload()
            ->nullable()
            ->live()
            ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set(
                'user_email',
                User::query()->where('tenant_id', auth()->user()?->tenant_id)->whereKey($state)->value('email'),
            ))
            ->helperText('Akun yang belum terhubung ke personel atau profil siswa. Role Siswa akan ditetapkan otomatis.');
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
}
