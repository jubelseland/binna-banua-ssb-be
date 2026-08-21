<?php

use App\Enums\UserRole;
use App\Filament\App\Resources\Students\Pages\ManageStudents;
use App\Models\Batch;
use App\Models\Student;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

it('lists only students from the current tenant', function (): void {
    $currentStudent = Student::factory()->recycle($this->user->tenant)->create([
        'name' => 'Siswa Tenant Aktif',
    ]);

    Filament::setTenant(null);
    $otherStudent = Student::factory()->create([
        'name' => 'Siswa Tenant Lain',
    ]);
    Filament::setTenant($this->user->tenant);

    Livewire::test(ManageStudents::class)
        ->assertCanSeeTableRecords([$currentStudent])
        ->assertCanNotSeeTableRecords([$otherStudent]);
});

it('can filter students by batch', function (): void {
    $morningBatch = Batch::factory()->recycle($this->user->tenant)->create([
        'name' => 'U-10 Pagi',
    ]);
    $afternoonBatch = Batch::factory()->recycle($this->user->tenant)->create([
        'name' => 'U-10 Sore',
    ]);
    $morningStudent = Student::factory()->recycle($this->user->tenant)->create([
        'name' => 'Siswa Pagi',
        'batch_id' => $morningBatch->id,
    ]);
    $afternoonStudent = Student::factory()->recycle($this->user->tenant)->create([
        'name' => 'Siswa Sore',
        'batch_id' => $afternoonBatch->id,
    ]);

    Livewire::test(ManageStudents::class)
        ->filterTable('batch_id', $morningBatch->id)
        ->assertCanSeeTableRecords([$morningStudent])
        ->assertCanNotSeeTableRecords([$afternoonStudent]);
});

it('can create a student for the current tenant', function (): void {
    $batch = Batch::factory()->recycle($this->user->tenant)->create();

    Livewire::test(ManageStudents::class)
        ->callAction(CreateAction::class, [
            'name' => 'Siswa Baru',
            'batch_id' => $batch->id,
            'birthdate' => '2015-05-10',
            'gender' => 'L',
            'address' => 'Jl. Lapangan 1',
            'join_date' => '2026-08-19',
            'status' => 'active',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    $student = Student::query()->where('name', 'Siswa Baru')->firstOrFail();

    expect($student->tenant_id)->toBe($this->user->tenant_id)
        ->and($student->batch_id)->toBe($batch->id)
        ->and($student->gender)->toBe('L')
        ->and($student->status)->toBe('active');
});

it('can edit a student', function (): void {
    $student = Student::factory()->recycle($this->user->tenant)->create([
        'name' => 'Nama Lama',
    ]);

    Livewire::test(ManageStudents::class)
        ->callAction(TestAction::make(EditAction::class)->table($student), [
            'name' => 'Nama Baru',
            'status' => 'inactive',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect($student->fresh())
        ->name->toBe('Nama Baru')
        ->status->toBe('inactive');
});

it('only offers unassigned student accounts from the current tenant', function (): void {
    $availableAccount = User::factory()->recycle($this->user->tenant)->create([
        'name' => 'Akun Siswa Tersedia',
        'role' => UserRole::Siswa,
    ]);
    $assignedAccount = User::factory()->recycle($this->user->tenant)->create([
        'name' => 'Akun Siswa Terpakai',
        'role' => UserRole::Siswa,
    ]);
    $otherRoleAccount = User::factory()->recycle($this->user->tenant)->create([
        'name' => 'Akun Pelatih',
        'role' => UserRole::Pelatih,
    ]);

    Student::factory()->recycle($this->user->tenant)->create([
        'user_id' => $assignedAccount->id,
    ]);

    $livewire = Livewire::test(ManageStudents::class)
        ->mountAction(CreateAction::class);
    $schemaMethod = new ReflectionMethod($livewire->instance(), 'getMountedActionSchema');
    $schemaMethod->setAccessible(true);
    $accountSelect = $schemaMethod->invoke($livewire->instance())
        ->getComponentByStatePath('user_id');

    expect($accountSelect)->not->toBeNull();

    $options = $accountSelect->getSearchResults('Akun');

    expect($options)
        ->toHaveKey($availableAccount->id)
        ->not->toHaveKey($assignedAccount->id)
        ->not->toHaveKey($otherRoleAccount->id);
});

it('can delete a student', function (): void {
    $student = Student::factory()->recycle($this->user->tenant)->create();

    Livewire::test(ManageStudents::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($student))
        ->assertNotified();

    expect(Student::query()->whereKey($student)->exists())->toBeFalse()
        ->and(Student::withTrashed()->whereKey($student)->exists())->toBeTrue();
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
