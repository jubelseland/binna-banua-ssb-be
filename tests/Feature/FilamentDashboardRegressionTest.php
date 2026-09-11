<?php

use App\Models\CoachAttendanceEntry;
use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\EmployeeAttendanceEntry;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantLocation;
use App\Models\TrainingSession;
use App\Models\User;
use App\Queries\TenantDashboardQuery;

test('tenant dashboard builds official and coach attendance trends', function (): void {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $employee = Employee::factory()->create(['tenant_id' => $tenant->id]);
    EmployeeAttendanceEntry::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
        'attendance_date' => today(),
        'status' => 'present',
    ]);
    $session = TrainingSession::factory()->create(['tenant_id' => $tenant->id, 'session_date' => today()]);
    $coach = CoachProfile::factory()->create(['tenant_id' => $tenant->id]);
    CoachAttendanceEntry::factory()->create([
        'tenant_id' => $tenant->id,
        'training_session_id' => $session->id,
        'coach_profile_id' => $coach->id,
        'status' => 'late',
    ]);

    $dashboard = app(TenantDashboardQuery::class)->for($user);

    expect($dashboard['officialAttendance']['present'])->toBe(1)
        ->and($dashboard['coachAttendance']['late'])->toBe(1);
});

test('tenant dashboard keeps the protected visual shell and renders canonical data', function (): void {
    $tenant = Tenant::factory()->create();
    $role = Role::query()->create([
        'tenant_id' => $tenant->id,
        'code' => 'admin',
        'name' => 'Administrator',
        'is_system' => true,
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->roles()->attach($role->id);

    $response = $this->actingAs($user)->get('/app/dashboard');

    $response->assertOk()
        ->assertSee('wire:poll.visible.10s', false)
        ->assertSee('Ringkasan Operasional')
        ->assertSee('Dashboard Utama')
        ->assertSee('Siswa aktif')
        ->assertSee('Shortcut cepat')
        ->assertSee('Tren kehadiran')
        ->assertSee('Tren absensi official')
        ->assertSee('Tren absensi pelatih')
        ->assertSee('Tren sesi latihan')
        ->assertSee('Status sesi latihan')
        ->assertSee('Cari menu sidebar atau data...')
        ->assertSee('ssb-operations-snapshot__line-chart', false)
        ->assertSee('ssb-operations-snapshot__pie-chart', false)
        ->assertSee('Ringkasan keuangan')
        ->assertSee('Agenda latihan hari ini');
});

test('student actor cannot enter the tenant web panel', function (): void {
    $tenant = Tenant::factory()->create();
    $student = User::factory()->asStudent()->create(['tenant_id' => $tenant->id]);

    $response = $this->actingAs($student)->get('/app/dashboard');

    $response->assertForbidden();
});

test('tenant profile navigation is marked active on the profile page', function (): void {
    $tenant = Tenant::factory()->create();
    TenantLocation::factory()->create(['tenant_id' => $tenant->id, 'slot' => 1]);
    TenantLocation::factory()->create(['tenant_id' => $tenant->id, 'slot' => 2]);
    $role = Role::query()->create([
        'tenant_id' => $tenant->id,
        'code' => 'admin',
        'name' => 'Administrator',
        'is_system' => true,
    ]);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->roles()->attach($role->id);

    $response = $this->actingAs($user)->get('/app/profile');

    $response->assertOk()
        ->assertSee('Profil SSB & Pengaturan')
        ->assertSee('Kelola identitas SSB, absensi, dan pengaturan dasar.')
        ->assertSee('Pengaturan SSB')
        ->assertSee('ssb-tenant-profile-page', false)
        ->assertSee('ssb-profile-tabs', false)
        ->assertSee('Logo SSB')
        ->assertSee('ssb-profile-location-tabs', false)
        ->assertSee('role="tablist"', false)
        ->assertSee('aria-label="Pengaturan SSB"', false)
        ->assertSee('role="tab"', false)
        ->assertSee('aria-selected', false)
        ->assertSeeInOrder(['Profil SSB', 'Pengaturan Absensi', 'Pengaturan Umum'])
        ->assertSee('Informasi Kontak')
        ->assertDontSee('Kontak & Lokasi')
        ->assertSee('Informasi Lokasi SSB')
        ->assertSee('Titik Lokasi 1')
        ->assertSee('Tambah Titik Lokasi Absen')
        ->assertSee('Hapus Titik Lokasi')
        ->assertSee('Konfigurasi Umum')
        ->assertDontSee('Aturan Pengajuan Izin')
        ->assertDontSee('Cooldown izin siswa')
        ->assertDontSee('Cooldown izin Official/Pelatih')
        ->assertSee('Konfigurasi Absensi')
        ->assertSee('Jam Masuk Kerja')
        ->assertSee('Toleransi Keterlambatan')
        ->assertSee('Radius Absensi')
        ->assertDontSee('Absensi aktif')
        ->assertDontSee('Slug')
        ->assertSee('aria-current="page"', false);
});
