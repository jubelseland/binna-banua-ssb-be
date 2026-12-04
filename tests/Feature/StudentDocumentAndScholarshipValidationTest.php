<?php

use App\Filament\App\Pages\ScholarshipStudents;
use App\Filament\App\Resources\Scholarships\Pages\ManageScholarships;
use App\Filament\App\Resources\Students\Pages\EditStudent;
use App\Filament\App\Resources\Students\RelationManagers\StudentDocumentsRelationManager;
use App\Filament\App\Resources\Students\RelationManagers\StudentScholarshipsRelationManager;
use App\Models\Role;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    Storage::fake('s3');
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'nationality' => 'WNI',
    ]);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('student document modal validates missing required fields and saves uploaded file cleanly', function (): void {
    Livewire::actingAs($this->admin)
        ->test(StudentDocumentsRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->callAction(TestAction::make('createDocument')->table(), [
            'document_type' => null,
            'file_path' => null,
        ])
        ->assertHasActionErrors([
            'document_type' => 'Jenis dokumen wajib dipilih.',
            'file_path' => 'File dokumen wajib diunggah.',
        ]);

    $pdf = UploadedFile::fake()->create('kartu-keluarga.pdf', 120, 'application/pdf');

    Livewire::actingAs($this->admin)
        ->test(StudentDocumentsRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->callAction(TestAction::make('createDocument')->table(), [
            'document_type' => 'family_card',
            'file_path' => $pdf,
        ])
        ->assertHasNoActionErrors()
        ->assertSee('Lihat file')
        ->assertTableActionDoesNotExist('viewDocument');

    $document = StudentDocument::query()
        ->where('student_id', $this->student->id)
        ->where('document_type', 'family_card')
        ->firstOrFail();

    expect($document->file_path)->toStartWith('students/documents/')
        ->and($document->original_name)->toBe('kartu-keluarga.pdf');

    Storage::disk('s3')->assertExists($document->file_path);

    $replacementImage = UploadedFile::fake()->image('kartu-keluarga-baru.png');
    $oldPath = $document->file_path;

    $editComponent = Livewire::actingAs($this->admin)
        ->test(StudentDocumentsRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->mountAction(TestAction::make('editDocument')->table($document))
        ->assertFormFieldDisabled('document_type')
        ->set('mountedActions.0.data.file_path', [])
        ->set('mountedActions.0.data.file_path.0', $replacementImage);

    expect($editComponent->get('mountedActions.0.data.file_path'))->not->toContain($oldPath);

    $editComponent
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($editComponent->instance()->mountedActions)->toBeEmpty();

    $document->refresh();

    expect($document->file_path)
        ->not->toBe($oldPath)
        ->toStartWith('students/documents/')
        ->toEndWith('.webp')
        ->and($document->original_name)->toBe('kartu-keluarga-baru.png');

    Storage::disk('s3')->assertMissing($oldPath);
    Storage::disk('s3')->assertExists($document->file_path);
});

test('student scholarship modal uses indonesian validation messages consistently', function (): void {
    $scholarship = Scholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'is_active' => true,
    ]);

    Livewire::actingAs($this->admin)
        ->test(StudentScholarshipsRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->callAction(TestAction::make('assignScholarship')->table(), [
            'scholarship_id' => null,
            'starts_on' => null,
            'notes' => str_repeat('a', 1001),
        ])
        ->assertHasActionErrors([
            'scholarship_id' => 'Beasiswa wajib dipilih.',
            'starts_on' => 'Tanggal mulai wajib diisi.',
            'notes' => 'Catatan maksimal 1000 karakter.',
        ]);

    Livewire::actingAs($this->admin)
        ->test(StudentScholarshipsRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->callAction(TestAction::make('assignScholarship')->table(), [
            'scholarship_id' => $scholarship->id,
            'starts_on' => '2026-10-10',
            'ends_on' => '2026-10-01',
        ])
        ->assertHasActionErrors([
            'ends_on' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ]);

    Livewire::actingAs($this->admin)
        ->test(StudentScholarshipsRelationManager::class, [
            'ownerRecord' => $this->student,
            'pageClass' => EditStudent::class,
        ])
        ->set('tableSearch', 'Reiciendis')
        ->callAction(TestAction::make('assignScholarship')->table(), [
            'scholarship_id' => $scholarship->id,
            'starts_on' => '2026-10-01',
            'ends_on' => '2026-12-01',
            'is_active' => true,
            'notes' => 'Beasiswa langsung tampil',
        ])
        ->assertHasNoActionErrors()
        ->assertSee($scholarship->name);
});

test('scholarship pages and resource forms use indonesian validation messages', function (): void {
    Livewire::actingAs($this->admin)
        ->test(ScholarshipStudents::class)
        ->callAction('assignScholarship', [
            'student_id' => null,
            'scholarship_id' => null,
            'starts_on' => '2026-10-10',
            'ends_on' => '2026-10-01',
            'notes' => str_repeat('b', 1001),
        ])
        ->assertHasActionErrors([
            'student_id' => 'Siswa wajib dipilih.',
            'scholarship_id' => 'Beasiswa wajib dipilih.',
            'ends_on' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'notes' => 'Catatan maksimal 1000 karakter.',
        ]);

    Livewire::actingAs($this->admin)
        ->test(ManageScholarships::class)
        ->callAction(CreateAction::class, [
            'name' => 'A',
            'discount_type' => 'percentage',
            'discount_value' => null,
            'notes' => str_repeat('c', 1001),
        ])
        ->assertHasActionErrors([
            'name' => 'Nama beasiswa minimal 2 karakter.',
            'discount_value' => 'Nilai diskon wajib diisi.',
            'notes' => 'Catatan maksimal 1000 karakter.',
        ]);
});

test('tab dokumen dan beasiswa pada detail siswa menggunakan label bahasa indonesia', function (): void {
    expect(StudentDocumentsRelationManager::getTitle($this->student, EditStudent::class))->toBe('Dokumen')
        ->and(StudentScholarshipsRelationManager::getTitle($this->student, EditStudent::class))->toBe('Beasiswa');

    Livewire::actingAs($this->admin)
        ->test(EditStudent::class, ['record' => $this->student->id])
        ->assertSee('Orang Tua / Wali')
        ->assertSee('Dokumen')
        ->assertSee('Beasiswa')
        ->assertDontSee('Documents')
        ->assertDontSee('Scholarships');
});
