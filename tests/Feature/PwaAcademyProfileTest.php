<?php

use App\Filament\App\Pages\TenantProfile;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $this->token = $this->student->createToken('academy-profile')->plainTextToken;
});

test('shared SSB profile returns academy identity and address email without homebase data', function (): void {
    expect(Schema::hasColumn('tenants', 'is_verified'))->toBeFalse();

    $this->tenant->update([
        'name' => 'FC Binna Banua',
        'academy_code' => '320121001',
        'owner_name' => 'Poniman',
        'founded_at' => '2021-05-02',
        'short_name' => 'Gondang / JK',
        'official_nickname' => 'Siluman Putih',
        'description' => 'Membina Bintang Muda Sepak Bola Indonesia Sejak 2021',
        'email' => 'info@example.com',
        'main_address' => 'Jl. Patani No. 1',
        'main_province' => 'Jawa Barat',
        'main_city' => 'Bogor',
        'main_district' => 'Cibinong',
        'main_postal_code' => '16911',
    ]);

    $this->withToken($this->token)
        ->getJson('/api/v1/pwa/ssb-profile')
        ->assertOk()
        ->assertJsonPath('data.name', 'FC Binna Banua')
        ->assertJsonPath('data.academy.id', '320121001')
        ->assertJsonMissingPath('data.academy.is_verified')
        ->assertJsonPath('data.academy.owner_name', 'Poniman')
        ->assertJsonPath('data.academy.founded_at', '2021-05-02')
        ->assertJsonPath('data.academy.short_name', 'Gondang / JK')
        ->assertJsonPath('data.academy.official_nickname', 'Siluman Putih')
        ->assertJsonPath('data.address.email', 'info@example.com')
        ->assertJsonPath('data.address.province', 'Jawa Barat')
        ->assertJsonMissingPath('data.homebase');
});

test('admin contacts endpoint returns labeled phone numbers and converts the legacy contact format', function (): void {
    $this->tenant->update([
        'email' => 'info@example.com',
        'phone' => '08123456789',
        'admin_contacts' => [
            ['label' => 'Finance', 'type' => 'phone', 'value' => '081111111111', 'channel' => 'whatsapp', 'channel_url' => 'https://wa.me/628111111111'],
        ],
    ]);

    $this->withToken($this->token)
        ->getJson('/api/v1/pwa/admin-contacts')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Finance')
        ->assertJsonPath('data.0.number', '081111111111')
        ->assertJsonPath('data.1.name', 'Telepon Akademi')
        ->assertJsonPath('data.1.number', '08123456789')
        ->assertJsonMissingPath('data.0.label')
        ->assertJsonMissingPath('data.0.type')
        ->assertJsonMissingPath('data.0.value');
});

test('academy profile dashboard renders the new profile CMS fields', function (): void {
    $this->tenant->update([
        'phone' => '08123456789',
        'admin_contacts' => null,
    ]);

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
        ->assertSee('Alamat Utama')
        ->assertSee('Informasi Kontak')
        ->assertSeeInOrder(['Alamat Utama', 'Email', 'Alamat Lengkap'])
        ->assertSee('Pemilik / Ketua / CEO')
        ->assertSee('Tanggal Berdiri')
        ->assertSee('Julukan Resmi')
        ->assertSee('Nama / Label Kontak')
        ->assertSee('Kontak Utama')
        ->assertSee('08123456789')
        ->assertSee('Tambah Kontak')
        ->assertDontSee('Akademi Resmi &amp; Terverifikasi')
        ->assertDontSee('Fasilitas Latihan &amp; Homebase')
        ->assertDontSee('Kontak Admin Tambahan');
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
        'admin_contacts' => [
            ['name' => 'Admin 1', 'number' => '081234567890'],
            ['name' => 'Finance', 'number' => '082222222222'],
        ],
        'email' => 'info@example.com',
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
        ->and($this->tenant->fresh()->admin_contacts[0])->toBe(['name' => 'Admin 1', 'number' => '081234567890'])
        ->and($this->tenant->fresh()->phone)->toBe('081234567890')
        ->and($this->tenant->fresh()->email)->toBe('info@example.com');
});
