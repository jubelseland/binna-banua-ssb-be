<?php

use App\Filament\App\Resources\Violations\Pages\ListViolations;
use App\Models\Batch;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Violation;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

it('can create a private violation through the tenant panel', function (): void {
    $batch = Batch::factory()->recycle($this->user->tenant)->create();
    $student = Student::factory()->recycle($this->user->tenant)->create([
        'batch_id' => $batch->id,
    ]);

    Livewire::test(ListViolations::class)
        ->callAction(CreateAction::class, [
            'student_id' => $student->id,
            'category' => 'indisipliner',
            'severity' => 'ringan',
            'incident_date' => '2026-08-25',
            'description' => 'Terlambat latihan',
            'status' => 'dalam_proses',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect(Violation::query()->where([
        'tenant_id' => $this->user->tenant_id,
        'student_id' => $student->id,
        'visibility' => 'private',
    ])->exists())->toBeTrue();
});

it('lists only private violations from the current tenant', function (): void {
    $student = Student::factory()->recycle($this->user->tenant)->create();
    $violation = Violation::factory()->create([
        'tenant_id' => $this->user->tenant_id,
        'student_id' => $student->id,
    ]);

    Filament::setTenant(null);
    $otherTenant = Tenant::factory()->create();
    $otherStudent = Student::factory()->create(['tenant_id' => $otherTenant->id]);
    $otherViolation = Violation::factory()->create([
        'tenant_id' => $otherTenant->id,
        'student_id' => $otherStudent->id,
    ]);
    Filament::setTenant($this->user->tenant);

    Livewire::test(ListViolations::class)
        ->assertCanSeeTableRecords([$violation])
        ->assertCanNotSeeTableRecords([$otherViolation]);
});
