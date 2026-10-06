<?php

use App\Filament\App\Pages\TenantProfile;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $this->token = $this->student->createToken('academy-profile')->plainTextToken;
});

test('shared SSB profile returns configured academy identity and homebase details', function (): void {
    $this->tenant->update([
        'name' => 'FC Binna Banua',
        'academy_code' => '320121001',
        'owner_name' => 'Poniman',
        'founded_at' => '2021-05-02',
        'short_name' => 'Gondang / JK',
        'official_nickname' => 'Siluman Putih',
        'description' => 'Membina Bintang Muda Sepak Bola Indonesia Sejak 2021',
        'is_verified' => true,
        'main_address' => 'Jl. Patani No. 1',
        'main_province' => 'Jawa Barat',
        'main_city' => 'Bogor',
        'main_district' => 'Cibinong',
        'main_postal_code' => '16911',
        'homebase_name' => 'Stadion Pakansari',
        'homebase_address' => 'Cibinong, Kab. Bogor',
        'homebase_description' => 'Lapangan dengan rumput bertaraf internasional.',
        'homebase_quality' => 'Kualitas FIFA Standar',
        'homebase_map_url' => 'https://maps.google.com/?q=Pakansari',
    ]);

    $this->withToken($this->token)
        ->getJson('/api/v1/pwa/ssb-profile')
        ->assertOk()
        ->assertJsonPath('data.name', 'FC Binna Banua')
        ->assertJsonPath('data.academy.id', '320121001')
        ->assertJsonPath('data.academy.is_verified', true)
        ->assertJsonPath('data.academy.owner_name', 'Poniman')
        ->assertJsonPath('data.academy.founded_at', '2021-05-02')
        ->assertJsonPath('data.academy.short_name', 'Gondang / JK')
        ->assertJsonPath('data.academy.official_nickname', 'Siluman Putih')
        ->assertJsonPath('data.address.province', 'Jawa Barat')
        ->assertJsonPath('data.homebase.name', 'Stadion Pakansari')
        ->assertJsonPath('data.homebase.quality', 'Kualitas FIFA Standar')
        ->assertJsonPath('data.homebase.map_url', 'https://maps.google.com/?q=Pakansari');
});

test('admin contacts endpoint returns dynamic contacts and retains legacy email and phone', function (): void {
    $this->tenant->update([
        'email' => 'info@example.com',
        'phone' => '08123456789',
        'admin_contacts' => [
            ['label' => 'Email Resmi', 'type' => 'email', 'value' => 'info@example.com', 'channel' => 'copy'],
            ['label' => 'Finance', 'type' => 'phone', 'value' => '081111111111', 'channel' => 'whatsapp', 'channel_url' => 'https://wa.me/628111111111'],
        ],
    ]);

    $this->withToken($this->token)
        ->getJson('/api/v1/pwa/admin-contacts')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.label', 'Email Resmi')
        ->assertJsonPath('data.1.label', 'Finance')
        ->assertJsonPath('data.1.channel', 'whatsapp')
        ->assertJsonPath('data.2.label', 'Telepon Akademi')
        ->assertJsonPath('data.2.value', '08123456789');
});

test('academy profile dashboard renders the new profile CMS fields', function (): void {
    $role = Role::query()->firstOrCreate([
        'tenant_id' => $this->tenant->id,
        'code' => 'admin',
    ], [
        'name' => 'Administrator',
        'is_system' => true,
    ]);
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach($role->id);

    $this->actingAs($admin)
        ->get('/app/profile')
        ->assertOk()
        ->assertSee('Pemilik / Ketua / CEO')
        ->assertSee('Tanggal Berdiri')
        ->assertSee('Julukan Resmi')
        ->assertSee('Nama Lapangan / Stadion')
        ->assertSee('Tambah Kontak');
});

test('academy profile dashboard saves academy fields and a variable contact list', function (): void {
    $role = Role::query()->firstOrCreate([
        'tenant_id' => $this->tenant->id,
        'code' => 'admin',
    ], [
        'name' => 'Administrator',
        'is_system' => true,
    ]);
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach($role->id);
    $this->actingAs($admin);

    $data = [
        'name' => 'Akademi Uji',
        'academy_code' => 'TEST-001',
        'owner_name' => 'Pemilik Uji',
        'founded_at' => '2020-01-15',
        'short_name' => 'AU',
        'official_nickname' => 'Julukan Uji',
        'description' => 'Deskripsi akademi uji',
        'is_verified' => true,
        'homebase_name' => 'Stadion Uji',
        'homebase_address' => 'Alamat stadion uji',
        'homebase_description' => 'Deskripsi stadion uji',
        'homebase_quality' => 'Standar Uji',
        'homebase_map_url' => 'https://maps.google.com/?q=test',
        'admin_contacts' => [
            ['label' => 'Pendaftaran', 'type' => 'phone', 'value' => '081234567890', 'channel' => 'whatsapp', 'channel_url' => 'https://wa.me/6281234567890'],
            ['label' => 'Finance', 'type' => 'email', 'value' => 'finance@example.com', 'channel' => 'copy', 'channel_url' => null],
        ],
        'main_address' => 'Alamat resmi uji',
        'main_province' => 'Jawa Barat',
        'main_city' => 'Bogor',
        'main_district' => 'Cibinong',
        'main_postal_code' => '16911',
        'attendance_location_count' => 1,
        'location_name' => 'Lapangan Utama',
        'location_address' => 'Alamat lapangan utama',
        'location_province' => 'Jawa Barat',
        'location_city' => 'Bogor',
        'location_district' => 'Cibinong',
        'location_postal_code' => '16911',
        'maps_latitude' => '-6.2000000',
        'maps_longitude' => '106.8000000',
        'work_start_time' => '07:00',
        'late_tolerance_minutes' => 30,
        'attendance_radius_meters' => 100,
        'attendance_require_selfie' => true,
        'timezone' => 'Asia/Jakarta',
    ];

    $handleRecordUpdate = new ReflectionMethod(TenantProfile::class, 'handleRecordUpdate');
    $handleRecordUpdate->invoke(app(TenantProfile::class), $this->tenant, $data);

    expect($this->tenant->fresh()->admin_contacts)->toHaveCount(2)
        ->and($this->tenant->fresh()->academy_code)->toBe('TEST-001')
        ->and($this->tenant->fresh()->homebase_name)->toBe('Stadion Uji');
});
