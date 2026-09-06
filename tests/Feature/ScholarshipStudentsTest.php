<?php

use App\Models\Role;
use App\Models\Scholarship;
use App\Models\StudentScholarship;
use App\Models\Tenant;
use App\Models\User;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $this->actingAs($this->admin);
});

test('scholarship students sidebar page lists students and exposes scholarship category filter', function (): void {
    $scholarship = Scholarship::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Beasiswa Prestasi']);
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $student->student->update(['name' => 'Siswa Beasiswa']);
    StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'scholarship_id' => $scholarship->id,
    ]);

    $this->get('/app/scholarship-students')
        ->assertOk()
        ->assertSee('Siswa Beasiswa')
        ->assertSee('Beasiswa Prestasi')
        ->assertSee('Kategori beasiswa');
});
