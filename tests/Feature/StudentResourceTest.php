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
use Filament\Tables\Columns\Column;
use Illuminate\Support\Facades\Storage;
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

it('does not render student photo previews in the dashboard table', function (): void {
    $table = Livewire::test(ManageStudents::class)->instance()->getTable();
    $hasPhotoColumn = collect($table->getColumns())
        ->contains(fn (Column $column): bool => $column->getName() === 'photo_url');

    expect($hasPhotoColumn)->toBeFalse();
});

it('uses the native Filament file item without an image preview', function (): void {
    $livewire = Livewire::test(ManageStudents::class)
        ->mountAction(CreateAction::class);
    $schemaMethod = new ReflectionMethod($livewire->instance(), 'getMountedActionSchema');
    $schemaMethod->setAccessible(true);
    $photoUpload = $schemaMethod->invoke($livewire->instance())
        ->getComponentByStatePath('photo_url');

    expect($photoUpload)->not->toBeNull()
        ->and($photoUpload->isPreviewable())->toBeFalse()
        ->and($photoUpload->getDiskName())->toBe('s3');

    $deleteCallback = new ReflectionProperty($photoUpload, 'deleteUploadedFileUsing');
    $deleteCallback->setAccessible(true);

    expect($deleteCallback->getValue($photoUpload))->toBeNull();
});

it('deletes the previous student photo only after the edit is submitted', function (): void {
    Storage::fake('s3');

    $oldPhotoPath = 'students/photos/old.webp';
    Storage::disk('s3')->put($oldPhotoPath, 'old-photo');

    $student = Student::factory()->recycle($this->user->tenant)->create([
        'photo_url' => $oldPhotoPath,
    ]);

    Storage::disk('s3')->assertExists($oldPhotoPath);

    Livewire::test(ManageStudents::class)
        ->callAction(TestAction::make(EditAction::class)->table($student), [
            'photo_url' => null,
        ])
        ->assertHasNoFormErrors();

    Storage::disk('s3')->assertMissing($oldPhotoPath);
    expect($student->fresh()->photo_url)->toBeNull();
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
