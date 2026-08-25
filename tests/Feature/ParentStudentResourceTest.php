<?php

use App\Enums\UserRole;
use App\Filament\App\Resources\ParentStudents\Pages\ListParentStudents;
use App\Models\Batch;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

function createParentStudentForDashboard(User $admin): array
{
    $parent = User::factory()->recycle($admin->tenant)->create([
        'role' => UserRole::OrangTua,
        'email' => fake()->unique()->safeEmail(),
    ]);
    $studentUser = User::factory()->recycle($admin->tenant)->create([
        'role' => UserRole::Siswa,
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('password-lama'),
    ]);
    $batch = Batch::factory()->recycle($admin->tenant)->create();
    $student = Student::factory()->recycle($admin->tenant)->create([
        'batch_id' => $batch->id,
        'user_id' => $studentUser->id,
    ]);

    return compact('parent', 'student', 'studentUser');
}

it('lists links for the current tenant only', function (): void {
    ['parent' => $parent, 'student' => $student] = createParentStudentForDashboard($this->user);
    $currentLink = ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $student->id,
    ]);

    $otherTenant = Tenant::factory()->create();
    Filament::setTenant(null);
    $otherParent = User::factory()->create([
        'tenant_id' => $otherTenant->id,
        'role' => UserRole::OrangTua,
    ]);
    $otherBatch = Batch::factory()->create(['tenant_id' => $otherTenant->id]);
    $otherStudent = Student::factory()->create([
        'tenant_id' => $otherTenant->id,
        'batch_id' => $otherBatch->id,
    ]);
    $otherLink = ParentStudent::factory()->create([
        'user_id' => $otherParent->id,
        'student_id' => $otherStudent->id,
    ]);
    Filament::setTenant($this->user->tenant);

    Livewire::test(ListParentStudents::class)
        ->assertCanSeeTableRecords([$currentLink])
        ->assertCanNotSeeTableRecords([$otherLink]);
});

it('can create and edit a parent student link', function (): void {
    ['parent' => $parent, 'student' => $student] = createParentStudentForDashboard($this->user);

    Livewire::test(ListParentStudents::class)
        ->callAction(CreateAction::class, [
            'user_id' => $parent->id,
            'student_id' => $student->id,
            'relation' => 'ibu',
            'is_primary_contact' => true,
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    $link = ParentStudent::query()->where([
        'user_id' => $parent->id,
        'student_id' => $student->id,
    ])->firstOrFail();

    Livewire::test(ListParentStudents::class)
        ->callAction(TestAction::make(EditAction::class)->table($link), [
            'relation' => 'wali',
            'is_primary_contact' => false,
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect($link->fresh()->relation)->toBe('wali');
});

it('can send credentials and delete a parent student link', function (): void {
    ['parent' => $parent, 'student' => $student, 'studentUser' => $studentUser] = createParentStudentForDashboard($this->user);
    $link = ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $student->id,
        'is_primary_contact' => true,
    ]);
    Livewire::test(ListParentStudents::class)
        ->callAction(TestAction::make('sendCredentials')->table($link))
        ->assertNotified();

    expect(Hash::check('password-lama', $studentUser->fresh()->password))->toBeFalse();

    Livewire::test(ListParentStudents::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($link))
        ->assertNotified();

    expect(ParentStudent::query()->whereKey($link)->exists())->toBeFalse();
});
