<?php

use App\Filament\App\Resources\Attendances\Pages\ManageAttendances;
use App\Filament\App\Resources\Schedules\Pages\ManageSchedules;
use App\Filament\App\Resources\SkillAssessments\Pages\ListSkillAssessments;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Coach;
use App\Models\Schedule;
use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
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

it('can create a schedule in the current tenant panel', function (): void {
    $batch = Batch::factory()->recycle($this->user->tenant)->create([
        'name' => 'U-10 Pagi',
    ]);

    Livewire::test(ManageSchedules::class)
        ->callAction(CreateAction::class, [
            'batch_id' => $batch->id,
            'session_date' => '2026-08-25',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'location' => 'Lapangan Utama',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect(Schedule::query()->where([
        'batch_id' => $batch->id,
        'location' => 'Lapangan Utama',
    ])->exists())->toBeTrue();
});

it('lists only current tenant attendance history in the panel', function (): void {
    $batch = Batch::factory()->recycle($this->user->tenant)->create();
    $student = Student::factory()->recycle($this->user->tenant)->create([
        'batch_id' => $batch->id,
    ]);
    $schedule = Schedule::factory()->create(['batch_id' => $batch->id]);
    Attendance::factory()->create([
        'schedule_id' => $schedule->id,
        'student_id' => $student->id,
        'recorded_by' => $this->user->id,
    ]);

    Filament::setTenant(null);
    $otherTenant = Tenant::factory()->create();
    $otherBatch = Batch::factory()->create(['tenant_id' => $otherTenant->id]);
    $otherStudent = Student::factory()->create(['batch_id' => $otherBatch->id]);
    $otherSchedule = Schedule::factory()->create(['batch_id' => $otherBatch->id]);
    Attendance::factory()->create([
        'schedule_id' => $otherSchedule->id,
        'student_id' => $otherStudent->id,
        'recorded_by' => $this->user->id,
    ]);

    Filament::setTenant($this->user->tenant);

    Livewire::test(ManageAttendances::class)
        ->assertCanSeeTableRecords([Attendance::query()->where('schedule_id', $schedule->id)->first()])
        ->assertCanNotSeeTableRecords([Attendance::query()->where('schedule_id', $otherSchedule->id)->first()]);
});

it('lists only current tenant skill assessment history in the panel', function (): void {
    $batch = Batch::factory()->recycle($this->user->tenant)->create();
    $student = Student::factory()->recycle($this->user->tenant)->create([
        'batch_id' => $batch->id,
    ]);
    $coach = Coach::factory()->recycle($this->user->tenant)->create();
    $assessment = SkillAssessment::factory()->create([
        'tenant_id' => $this->user->tenant_id,
        'student_id' => $student->id,
        'coach_id' => $coach->id,
        'assessment_date' => '2026-08-25',
        'category' => 'teknik',
        'score' => 85,
    ]);

    Filament::setTenant(null);
    $otherTenant = Tenant::factory()->create();
    $otherStudent = Student::factory()->create(['tenant_id' => $otherTenant->id]);
    $otherCoach = Coach::factory()->create(['tenant_id' => $otherTenant->id]);
    $otherAssessment = SkillAssessment::factory()->create([
        'tenant_id' => $otherTenant->id,
        'student_id' => $otherStudent->id,
        'coach_id' => $otherCoach->id,
    ]);

    Filament::setTenant($this->user->tenant);

    Livewire::test(ListSkillAssessments::class)
        ->assertCanSeeTableRecords([$assessment])
        ->assertCanNotSeeTableRecords([$otherAssessment]);
});
