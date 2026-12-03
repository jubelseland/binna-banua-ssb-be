<?php

use App\Filament\App\Resources\Students\Pages\EditStudent;
use App\Filament\App\Resources\Students\RelationManagers\StudentGuardiansRelationManager;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    config(['phone_registry.writes_enabled' => true]);
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'phone' => null,
    ]);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('guardian modal surfaces validation messages for invalid phone, required fields, email, and field bounds', function (): void {
    Livewire::actingAs($this->admin)
        ->test(StudentGuardiansRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->callAction(TestAction::make('createGuardian')->table(), [
            'name' => '   ',
            'relation' => null,
            'occupation' => str_repeat('a', 101),
            'phone' => '+1 (853) 704-9281',
            'email' => 'bukan-email',
            'address' => str_repeat('b', 1001),
            'is_primary_contact' => false,
            'is_emergency_contact' => false,
            'notes' => str_repeat('c', 1001),
        ])
        ->assertHasActionErrors([
            'name' => 'required',
            'relation' => 'required',
            'occupation' => 'max',
            'phone' => 'Nomor telepon tidak valid. Periksa kembali format nomor telepon.',
            'email' => 'email',
            'address' => 'max',
            'notes' => 'max',
        ]);

    expect(StudentGuardian::query()->where('student_id', $this->student->id)->count())->toBe(0);
});

test('guardian modal validates short name, invalid relation option, and phone conflict', function (): void {
    Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'phone' => '+6281234567899',
    ]);

    Livewire::actingAs($this->admin)
        ->test(StudentGuardiansRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->callAction(TestAction::make('createGuardian')->table(), [
            'name' => 'A',
            'relation' => 'invalid-relation',
            'phone' => '081234567899',
            'email' => null,
        ])
        ->assertHasActionErrors([
            'name' => 'min',
            'relation' => 'in',
            'phone' => 'Nomor telepon sudah digunakan identitas lain.',
        ]);
});

test('guardian modal creates and edits guardian with trimmed values while preserving own phone', function (): void {
    Livewire::actingAs($this->admin)
        ->test(StudentGuardiansRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->callAction(TestAction::make('createGuardian')->table(), [
            'name' => '  Budi Santoso  ',
            'relation' => 'father',
            'occupation' => '  Wiraswasta  ',
            'phone' => '  081234567888  ',
            'email' => '  budi@contoh.com  ',
            'address' => '  Jl. Merdeka No. 1  ',
            'is_primary_contact' => true,
            'is_emergency_contact' => false,
            'notes' => '  Penanggung jawab utama  ',
        ])
        ->assertHasNoActionErrors()
        ->assertSee('Budi Santoso');

    $guardian = StudentGuardian::query()
        ->where('student_id', $this->student->id)
        ->firstOrFail();

    expect($guardian)
        ->name->toBe('Budi Santoso')
        ->relation->toBe('father')
        ->occupation->toBe('Wiraswasta')
        ->phone->toBe('081234567888')
        ->email->toBe('budi@contoh.com')
        ->address->toBe('Jl. Merdeka No. 1')
        ->is_primary_contact->toBeTrue()
        ->notes->toBe('Penanggung jawab utama');

    Livewire::actingAs($this->admin)
        ->test(StudentGuardiansRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->assertTableColumnDoesNotExist('address')
        ->callAction(TestAction::make('editGuardian')->table($guardian), [
            'name' => '  Budi Santoso Jr  ',
            'relation' => 'father',
            'occupation' => '  Pegawai Negeri  ',
            'phone' => '081234567888',
            'email' => 'budi.jr@contoh.com',
            'address' => 'Jl. Sudirman No. 2',
            'is_primary_contact' => true,
            'is_emergency_contact' => true,
            'notes' => 'Diperbarui',
        ])
        ->assertHasNoActionErrors();

    expect($guardian->fresh())
        ->name->toBe('Budi Santoso Jr')
        ->occupation->toBe('Pegawai Negeri')
        ->phone->toBe('081234567888')
        ->email->toBe('budi.jr@contoh.com')
        ->address->toBe('Jl. Sudirman No. 2')
        ->is_emergency_contact->toBeTrue()
        ->notes->toBe('Diperbarui');
});

test('guardian modal maps backend ValidationException from phone registry to modal phone field', function (): void {
    config(['phone_registry.writes_enabled' => false]);
    $legacyGuardian = StudentGuardian::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $this->student->id,
        'name' => 'Wali Lama',
        'relation' => 'guardian',
        'phone' => '081234567700',
    ]);

    config(['phone_registry.writes_enabled' => true]);

    Livewire::actingAs($this->admin)
        ->test(StudentGuardiansRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->callAction(TestAction::make('editGuardian')->table($legacyGuardian), [
            'name' => 'Wali Lama',
            'relation' => 'guardian',
            'phone' => '081234567701',
        ])
        ->assertHasActionErrors([
            'phone' => 'Registry telepon belum siap untuk perubahan ini. Hubungi administrator.',
        ]);
});
