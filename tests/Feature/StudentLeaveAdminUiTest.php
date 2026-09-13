<?php

use App\Filament\App\Resources\StudentLeaves\Pages\ManageStudentLeaves;
use App\Filament\App\Resources\StudentLeaves\StudentLeaveResource;
use App\Models\Role;
use App\Models\StudentLeaveRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DocumentStorage;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
});

test('admin can review student leaves from the table and edit review fields', function (): void {
    Storage::fake('s3');
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $attachmentPath = 'students/leaves/student-note.pdf';
    Storage::disk('s3')->put($attachmentPath, 'fake document');
    $leave = StudentLeaveRequest::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'attachment_path' => $attachmentPath,
    ]);
    $coachApprovedLeave = StudentLeaveRequest::factory()->coachApproved()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'coach_reviewed_at' => now()->subMinutes(2),
    ]);
    $adminRejectedAfterCoach = StudentLeaveRequest::factory()->coachApproved()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'coach_reviewed_at' => now()->subMinutes(2),
    ]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    $component = Livewire::actingAs($this->admin)->test(ManageStudentLeaves::class);

    $component
        ->assertCanSeeTableRecords([$leave, $coachApprovedLeave, $adminRejectedAfterCoach])
        ->assertSee('Persetujuan')
        ->assertSee('Disetujui Coach')
        ->assertTableActionVisible('viewAttachment', $leave)
        ->assertTableActionHidden('adminApprove', $leave)
        ->assertTableActionHidden('adminReject', $leave)
        ->assertTableActionVisible('adminApprove', $coachApprovedLeave)
        ->assertTableActionVisible('adminReject', $coachApprovedLeave)
        ->callTableAction('adminApprove', $coachApprovedLeave, ['admin_review_notes' => 'Disetujui admin.'])
        ->assertNotified()
        ->callTableAction('adminReject', $adminRejectedAfterCoach, ['admin_review_notes' => 'Ditolak admin.'])
        ->assertNotified();

    expect($coachApprovedLeave->refresh()->status)->toBe('approved')
        ->and($coachApprovedLeave->admin_review_notes)->toBe('Disetujui admin.')
        ->and($coachApprovedLeave->approval_source)->toBe('admin')
        ->and($adminRejectedAfterCoach->refresh()->status)->toBe('rejected')
        ->and($adminRejectedAfterCoach->admin_review_notes)->toBe('Ditolak admin.');
});

test('admin review form enables status, notes, and student leave attachments', function (): void {
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $leave = StudentLeaveRequest::factory()->coachApproved()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
    ]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));
    $component = Livewire::actingAs($this->admin)->test(ManageStudentLeaves::class);

    $component
        ->mountTableAction('edit', $leave)
        ->assertFormFieldEnabled('status')
        ->assertFormFieldEnabled('admin_review_notes')
        ->assertFormFieldExists('attachment_path')
        ->unmountTableAction();

    $component
        ->callTableAction('edit', $leave, [
            'status' => 'approved',
            'admin_review_notes' => 'Disetujui dari form edit.',
        ])
        ->assertNotified();

    $components = collect(StudentLeaveResource::formComponents())->keyBy(
        static fn (object $component): string => $component->getName(),
    );

    expect($components['attachment_path'])
        ->toBeInstanceOf(FileUpload::class)
        ->and($components['attachment_path']->isOpenable())->toBeTrue()
        ->and($components['attachment_path']->getMaxSize())->toBe(DocumentStorage::MAX_SIZE_KB);

    expect($leave->refresh()->status)->toBe('approved')
        ->and($leave->admin_review_notes)->toBe('Disetujui dari form edit.')
        ->and($leave->approval_source)->toBe('admin');
});
