<?php

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

it('stores notification notifiable IDs as UUID-compatible strings', function (): void {
    expect(Schema::getColumnType('notifications', 'notifiable_id'))
        ->toBeIn(['string', 'varchar', 'character varying']);
});

it('stores a student with its domain relationships', function (): void {
    $tenant = Tenant::factory()->create();
    $batch = Batch::factory()->create(['tenant_id' => $tenant->id]);
    $studentUser = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Siswa,
    ]);

    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $studentUser->id,
        'batch_id' => $batch->id,
    ]);

    expect(Str::isUuid($student->id))->toBeTrue()
        ->and(Str::isUuid($studentUser->id))->toBeTrue()
        ->and($student->tenant->is($tenant))->toBeTrue()
        ->and($student->user->is($studentUser))->toBeTrue()
        ->and($student->batch->is($batch))->toBeTrue()
        ->and($student->status)->toBe('active');

    $this->assertModelExists($student);
});

it('relates parents and students through parent_student', function (): void {
    $tenant = Tenant::factory()->create();
    $batch = Batch::factory()->create(['tenant_id' => $tenant->id]);
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
    ]);

    $link = ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $student->id,
        'relation' => 'ibu',
    ]);

    expect($link->user->is($parent))->toBeTrue()
        ->and($link->student->is($student))->toBeTrue()
        ->and($student->parents)->toHaveCount(1)
        ->and($student->parents->first()->is($parent))->toBeTrue()
        ->and($student->parents->first()->pivot->relation)->toBe('ibu')
        ->and($parent->children)->toHaveCount(1)
        ->and($parent->children->first()->is($student))->toBeTrue();
});
