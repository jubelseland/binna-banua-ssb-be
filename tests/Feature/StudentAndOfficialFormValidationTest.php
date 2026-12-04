<?php

use App\Filament\App\Resources\Employees\Pages\CreateEmployee;
use App\Filament\App\Resources\Employees\Pages\EditEmployee;
use App\Filament\App\Resources\Students\Pages\CreateStudent;
use App\Filament\App\Resources\Students\Pages\EditStudent;
use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['phone_registry.writes_enabled' => false]);
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('official create validates required fields, formats, dates, and uniqueness', function (): void {
    $coachRole = Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'pelatih')->firstOrFail();

    Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'nik' => '3201010101010001',
        'ktp_number' => '3201010101010002',
        'kta_number' => 'KTA-2026-001',
    ]);
    $existingCoach = Employee::factory()->create(['tenant_id' => $this->tenant->id]);
    CoachProfile::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $existingCoach->id,
        'license_number' => 'AFC-C-001',
    ]);

    Livewire::actingAs($this->admin)
        ->test(CreateEmployee::class)
        ->fillForm([
            'account_mode' => 'create',
            'account_email' => '',
            'account_password' => '',
            'role_id' => null,
            'full_name' => '   ',
            'employment_status' => null,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'account_email' => 'required',
            'account_password' => 'required',
            'role_id' => 'required',
            'full_name' => 'required',
            'employment_status' => 'required',
        ])
        ->assertSee('Email akun wajib diisi.')
        ->assertSee('Kata sandi akun wajib diisi.')
        ->assertSee('Peran Official wajib dipilih.')
        ->assertSee('Nama lengkap wajib diisi.')
        ->assertSee('Status Official wajib dipilih.');

    Livewire::actingAs($this->admin)
        ->test(CreateEmployee::class)
        ->fillForm([
            'account_mode' => 'assign',
            'user_id' => null,
            'role_id' => $coachRole->id,
            'full_name' => 'A',
            'nik' => '12345abc',
            'ktp_number' => '12345',
            'kta_number' => 'KTA 001@!',
            'gender' => 'invalid-gender',
            'religion' => 'invalid-religion',
            'license_number' => 'AFC-C-001',
            'birth_date' => now()->addDay()->toDateString(),
            'birth_place' => str_repeat('X', 151),
            'join_date' => '2020-01-01',
            'employment_status' => 'invalid-status',
            'address' => str_repeat('Y', 1001),
        ])
        ->call('create')
        ->assertHasFormErrors([
            'user_id' => 'required',
            'full_name' => 'min',
            'nik',
            'ktp_number',
            'kta_number',
            'gender',
            'religion',
            'license_number' => 'unique',
            'birth_date',
            'birth_place' => 'max',
            'employment_status',
            'address' => 'max',
        ])
        ->assertSee('Akun pengguna wajib dipilih.')
        ->assertSee('Nama lengkap minimal 2 karakter.')
        ->assertSee('NIK harus terdiri dari 16 digit angka.')
        ->assertSee('No. KTP harus terdiri dari 16 digit angka.')
        ->assertSee('No. KTA hanya boleh berisi huruf, angka, titik, garis miring, atau tanda hubung.')
        ->assertSee('Lisensi Pelatih sudah digunakan oleh pelatih lain.')
        ->assertSee('Tanggal lahir tidak boleh melebihi hari ini.')
        ->assertSee('Tempat lahir maksimal 150 karakter.')
        ->assertSee('Alamat maksimal 1000 karakter.');

    Livewire::actingAs($this->admin)
        ->test(CreateEmployee::class)
        ->fillForm([
            'account_mode' => 'create',
            'account_email' => 'not-an-email',
            'account_password' => '1234567',
            'role_id' => $coachRole->id,
            'full_name' => 'Official Tanggal Salah',
            'nik' => '3201010101010001',
            'ktp_number' => '3201010101010002',
            'kta_number' => 'KTA-2026-001',
            'birth_date' => '1990-05-10',
            'join_date' => '1990-05-09',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'account_email' => 'email',
            'account_password' => 'min',
            'nik' => 'NIK sudah digunakan oleh official lain.',
            'ktp_number' => 'No. KTP sudah digunakan oleh official lain.',
            'kta_number' => 'No. KTA sudah digunakan oleh official lain.',
            'join_date',
        ])
        ->assertSee('Format email akun tidak valid.')
        ->assertSee('Kata sandi akun minimal 8 karakter.')
        ->assertSee('NIK sudah digunakan oleh official lain.')
        ->assertSee('No. KTP sudah digunakan oleh official lain.')
        ->assertSee('No. KTA sudah digunakan oleh official lain.')
        ->assertSee('Tanggal bergabung tidak boleh sebelum tanggal lahir.');
});

test('official create and edit succeed with valid values and enforce coach role lock', function (): void {
    $coachRole = Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'pelatih')->firstOrFail();
    $adminRole = Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->firstOrFail();

    Livewire::actingAs($this->admin)
        ->test(CreateEmployee::class)
        ->fillForm([
            'account_mode' => 'create',
            'account_email' => 'pelatih.valid@example.com',
            'account_password' => 'password123',
            'role_id' => $coachRole->id,
            'full_name' => '  Coach Valid  ',
            'nik' => '3201010101019001',
            'ktp_number' => '3201010101019002',
            'kta_number' => 'KTA-2026/009.A',
            'gender' => 'laki-laki',
            'religion' => 'islam',
            'license_number' => 'AFC-B-009',
            'phone' => '081234500999',
            'birth_date' => '1990-05-10',
            'birth_place' => '  Bandung  ',
            'join_date' => '2025-01-15',
            'employment_status' => 'active',
            'address' => '  Jl. Stadion No. 1  ',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $employee = Employee::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('nik', '3201010101019001')
        ->firstOrFail();

    expect($employee->full_name)->toBe('Coach Valid')
        ->and($employee->birth_place)->toBe('Bandung')
        ->and($employee->address)->toBe('Jl. Stadion No. 1')
        ->and($employee->coachProfile?->license_number)->toBe('AFC-B-009');

    Livewire::actingAs($this->admin)
        ->test(EditEmployee::class, ['record' => $employee->id])
        ->fillForm([
            'role_id' => $adminRole->id,
            'user_email' => 'invalid-email',
            'user_password' => 'short',
        ])
        ->call('save')
        ->assertHasFormErrors([
            'role_id',
            'user_email' => 'email',
            'user_password' => 'min',
        ])
        ->assertSee('Official yang sudah memiliki Profil Coach harus tetap menggunakan peran Pelatih.');

    Livewire::actingAs($this->admin)
        ->test(EditEmployee::class, ['record' => $employee->id])
        ->fillForm([
            'role_id' => $coachRole->id,
            'nik' => '3201010101019001',
            'ktp_number' => '3201010101019002',
            'kta_number' => 'KTA-2026/009.A',
            'license_number' => 'AFC-B-009',
            'birth_date' => '1990-05-10',
            'join_date' => '1990-05-10',
        ])
        ->call('save')
        ->assertHasNoFormErrors();
});

test('student create and edit validate field formats, lengths, options, and dates', function (): void {
    Livewire::actingAs($this->admin)
        ->test(CreateStudent::class)
        ->fillForm([
            'name' => '   ',
            'birth_date' => now()->addDay()->toDateString(),
            'birth_place' => str_repeat('B', 151),
            'nik' => '123.45',
            'nationality' => 'invalid',
            'nisn' => '123456789',
            'gender' => 'invalid',
            'religion' => 'invalid',
            'phone' => '081234567890',
            'address' => str_repeat('A', 1001),
            'registration_status' => 'invalid',
            'player_status' => 'invalid',
            'registration_notes' => str_repeat('N', 1001),
            'account_mode' => 'create',
            'account_email' => 'bukan-email',
            'account_password' => '12345',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'name' => 'required',
            'birth_date',
            'birth_place' => 'max',
            'nik',
            'nationality',
            'nisn',
            'gender',
            'religion',
            'address' => 'max',
            'registration_status',
            'player_status',
            'registration_notes' => 'max',
            'account_email' => 'email',
            'account_password' => 'min',
        ])
        ->assertSee('Nama lengkap wajib diisi.')
        ->assertSee('Tanggal lahir tidak boleh melebihi hari ini.')
        ->assertSee('Tempat lahir maksimal 150 karakter.')
        ->assertSee('NIK harus terdiri dari 16 digit angka.')
        ->assertSee('NISN harus terdiri dari 10 digit angka.')
        ->assertSee('Alamat maksimal 1000 karakter.')
        ->assertSee('Catatan pendaftaran maksimal 1000 karakter.')
        ->assertSee('Format email akun tidak valid.')
        ->assertSee('Kata sandi akun minimal 6 karakter.');

    Livewire::actingAs($this->admin)
        ->test(CreateStudent::class)
        ->fillForm([
            'name' => 'A',
            'birth_date' => '2012-05-20',
            'join_date' => '2012-05-19',
            'phone' => '081234567890',
            'account_mode' => 'none',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'name' => 'min',
            'join_date',
        ])
        ->assertSee('Nama lengkap minimal 2 karakter.')
        ->assertSee('Tanggal bergabung tidak boleh sebelum tanggal lahir.');

    $student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'birth_date' => '2012-05-20',
        'nik' => '3201010101018888',
        'nisn' => '0011223344',
        'phone' => '081288889999',
    ]);

    Livewire::actingAs($this->admin)
        ->test(CreateStudent::class)
        ->fillForm([
            'name' => 'Siswa Duplikat Form',
            'birth_date' => '2012-05-20',
            'nik' => '3201010101018888',
            'nisn' => '0011223344',
            'phone' => '081288887777',
            'account_mode' => 'none',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'nik' => 'NIK sudah digunakan oleh siswa lain.',
            'nisn' => 'NISN sudah digunakan oleh siswa lain.',
        ])
        ->assertSee('NIK sudah digunakan oleh siswa lain.')
        ->assertSee('NISN sudah digunakan oleh siswa lain.');

    Livewire::actingAs($this->admin)
        ->test(EditStudent::class, ['record' => $student->id])
        ->fillForm([
            'name' => '  Siswa Valid Edit  ',
            'birth_place' => '  Surabaya  ',
            'nik' => '3201010101018888',
            'nisn' => '0011223344',
            'join_date' => '2024-07-01',
            'address' => '  Jl. Pemuda 10  ',
            'registration_notes' => '  Catatan rapi  ',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->refresh()->name)->toBe('Siswa Valid Edit')
        ->and($student->birth_place)->toBe('Surabaya')
        ->and($student->address)->toBe('Jl. Pemuda 10')
        ->and($student->registration_notes)->toBe('Catatan rapi');
});
