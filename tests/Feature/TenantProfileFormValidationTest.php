<?php

use App\Enums\DeploymentMode;
use App\Filament\App\Pages\TenantProfile;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['phone_registry.writes_enabled' => false]);
    $this->tenant = Tenant::factory()->create([
        'name' => 'Development Tenant',
        'phone' => null,
    ]);
    $role = Role::query()->create([
        'tenant_id' => $this->tenant->id,
        'code' => 'admin',
        'name' => 'Administrator',
        'is_system' => true,
    ]);
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach($role->id);
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
    Filament::setTenant($this->tenant);
});

test('academy profile tab validates required fields, lengths, dates, email, postal code, and contacts', function (): void {
    Livewire::test(TenantProfile::class)
        ->fillForm([
            'name' => '   ',
            'academy_code' => str_repeat('C', 31),
            'owner_name' => 'A',
            'founded_at' => now()->addDay()->toDateString(),
            'short_name' => str_repeat('S', 81),
            'official_nickname' => str_repeat('J', 101),
            'description' => str_repeat('D', 2001),
            'email' => 'bukan-email',
            'main_address' => str_repeat('A', 1001),
            'main_province' => str_repeat('P', 101),
            'main_city' => str_repeat('K', 101),
            'main_district' => str_repeat('K', 101),
            'main_postal_code' => '12AB',
            'phone' => '0812',
            'admin_contacts' => [
                ['name' => 'A', 'number' => '12345'],
            ],
        ])
        ->callAction(TestAction::make('saveAcademyProfile')->schemaComponent(true, 'form'))
        ->assertHasFormErrors([
            'name' => 'required',
            'academy_code' => 'max',
            'owner_name' => 'min',
            'founded_at',
            'short_name' => 'max',
            'official_nickname' => 'max',
            'description' => 'max',
            'email' => 'email',
            'main_address' => 'max',
            'main_province' => 'max',
            'main_city' => 'max',
            'main_district' => 'max',
            'main_postal_code',
            'phone' => 'min',
            'admin_contacts.0.name' => 'min',
            'admin_contacts.0.number' => 'min',
        ])
        ->assertSee('Nama Akademi wajib diisi.')
        ->assertSee('ID Akademi maksimal 30 karakter.')
        ->assertSee('Nama Pemilik / Ketua / CEO minimal 2 karakter.')
        ->assertSee('Tanggal berdiri tidak boleh melebihi hari ini.')
        ->assertSee('Format email Akademi tidak valid.')
        ->assertSee('Kode Pos harus terdiri dari 5 digit angka.')
        ->assertSee('Telepon Resmi Akademi minimal 8 digit.')
        ->assertSee('Nama / Label Kontak minimal 2 karakter.')
        ->assertSee('Nomor kontak minimal 8 digit.');

    Livewire::test(TenantProfile::class)
        ->fillForm([
            'name' => 'Akademi Hebat',
            'phone' => '081234567890',
            'admin_contacts' => [
                ['name' => 'Admin 1', 'number' => '6281234567890'],
                ['name' => 'Admin 2', 'number' => '081298765432'],
                ['name' => 'Admin 3', 'number' => '6281298765432'],
            ],
        ])
        ->callAction(TestAction::make('saveAcademyProfile')->schemaComponent(true, 'form'))
        ->assertHasErrors([
            'data.admin_contacts.0.number',
            'data.admin_contacts.1.number',
            'data.admin_contacts.2.number',
        ])
        ->assertSee('Nomor kontak tidak boleh sama dengan Telepon Resmi Akademi.')
        ->assertSee('Nomor kontak tidak boleh duplikat.');
});

test('academy profile tab saves trimmed and normalized valid data', function (): void {
    Livewire::test(TenantProfile::class)
        ->fillForm([
            'name' => '  Akademi Binna Banua  ',
            'academy_code' => '  ABB-01  ',
            'owner_name' => '  Budi Santoso  ',
            'founded_at' => '2020-05-10',
            'short_name' => '  ABB  ',
            'official_nickname' => '  Macan Muda  ',
            'description' => '  Pembinaan usia dini.  ',
            'email' => '  Info@Akademi.ID  ',
            'main_address' => '  Jl. Stadion No. 1  ',
            'main_province' => '  Jawa Barat  ',
            'main_city' => '  Bandung  ',
            'main_district' => '  Coblong  ',
            'main_postal_code' => '40132',
            'phone' => '081234567890',
            'admin_contacts' => [
                ['name' => '  Admin Utama  ', 'number' => '081298765432'],
            ],
        ])
        ->callAction(TestAction::make('saveAcademyProfile')->schemaComponent(true, 'form'))
        ->assertHasNoFormErrors()
        ->assertNotified('Profil Akademi berhasil disimpan.');

    $fresh = $this->tenant->fresh();

    expect($fresh->name)->toBe('Akademi Binna Banua')
        ->and($fresh->academy_code)->toBe('ABB-01')
        ->and($fresh->owner_name)->toBe('Budi Santoso')
        ->and($fresh->email)->toBe('info@akademi.id')
        ->and($fresh->main_postal_code)->toBe('40132')
        ->and($fresh->phone)->toBe('081234567890')
        ->and($fresh->admin_contacts[0]['name'])->toBe('Admin Utama');
});

test('attendance settings tab validates location fields, coordinates, and schedule rules', function (): void {
    Livewire::test(TenantProfile::class)
        ->fillForm([
            'attendance_location_count' => 2,
            'location_name' => 'A',
            'location_address' => '   ',
            'location_postal_code' => 'ABCDE',
            'maps_latitude' => 95,
            'maps_longitude' => -181,
            'location_two_name' => '',
            'location_two_latitude' => null,
            'location_two_longitude' => 200,
            'work_start_time' => '',
            'late_tolerance_minutes' => -1,
            'attendance_radius_meters' => 0,
        ])
        ->callAction(TestAction::make('saveAttendanceSettings')->schemaComponent(true, 'form'))
        ->assertHasFormErrors([
            'location_name' => 'min',
            'location_address' => 'required',
            'location_postal_code',
            'maps_latitude' => 'max',
            'maps_longitude' => 'min',
            'location_two_name' => 'required',
            'location_two_latitude' => 'required',
            'location_two_longitude' => 'max',
            'work_start_time' => 'required',
            'late_tolerance_minutes' => 'min',
            'attendance_radius_meters' => 'min',
        ])
        ->assertSee('Nama Titik Lokasi 1 minimal 2 karakter.')
        ->assertSee('Alamat Lengkap lokasi wajib diisi.')
        ->assertSee('Kode Pos harus terdiri dari 5 digit angka.')
        ->assertSee('Latitude maksimal 90.')
        ->assertSee('Longitude minimal -180.')
        ->assertSee('Nama Titik Lokasi 2 wajib diisi.')
        ->assertSee('Latitude Titik Lokasi 2 wajib diisi.')
        ->assertSee('Jam Masuk Kerja wajib diisi.')
        ->assertSee('Toleransi Keterlambatan minimal 0 menit.')
        ->assertSee('Radius Absensi minimal 1 meter.');
});

test('general settings and receiving account tabs validate timezone and giro fields', function (): void {
    PlatformSetting::query()->updateOrCreate(['id' => 1], [
        'deployment_mode' => DeploymentMode::SaaSMultiTenant->value,
    ]);

    Livewire::test(TenantProfile::class)
        ->fillForm([
            'timezone' => 'Invalid/Zone',
        ])
        ->callAction(TestAction::make('saveGeneralSettings')->schemaComponent(true, 'form'))
        ->assertHasFormErrors(['timezone'])
        ->assertSee('Zona waktu tidak valid.');

    Livewire::test(TenantProfile::class)
        ->fillForm([
            'giro_bank_identifier' => 'BCA',
            'giro_account_number' => '1234',
            'giro_account_name' => 'A',
        ])
        ->callAction(TestAction::make('saveReceivingAccount')->schemaComponent(true, 'form'))
        ->assertHasFormErrors([
            'giro_bank_identifier',
            'giro_account_number' => 'min',
            'giro_account_name' => 'min',
        ])
        ->assertSee('Bank tidak valid.')
        ->assertSee('Nomor Rekening Giro BTN minimal 8 digit.')
        ->assertSee('Nama pemilik rekening minimal 2 karakter.');

    Livewire::test(TenantProfile::class)
        ->fillForm([
            'giro_bank_identifier' => 'BTN',
            'giro_account_number' => '00123456789012',
            'giro_account_name' => '',
        ])
        ->callAction(TestAction::make('saveReceivingAccount')->schemaComponent(true, 'form'))
        ->assertHasFormErrors(['giro_account_name' => 'required_with'])
        ->assertSee('Nama pemilik rekening wajib diisi jika nomor rekening diisi.');
});
