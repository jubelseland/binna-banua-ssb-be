<?php

use App\Actions\Finance\CreateFinanceBill;
use App\Exports\ScholarshipStudentExport;
use App\Filament\App\Pages\ScholarshipStudents;
use App\Models\AgeClass;
use App\Models\BillType;
use App\Models\FinanceBill;
use App\Models\FinancePaymentAttempt;
use App\Models\Role;
use App\Models\Scholarship;
use App\Models\ScholarshipBillType;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\User;
use App\Support\StudentValueLabel;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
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
        ->assertSee('Kategori beasiswa')
        ->assertSee('Export Excel');
});

test('scholarship management page lets an admin assign a scholarship to a student', function (): void {
    $scholarship = Scholarship::factory()->create(['tenant_id' => $this->tenant->id]);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Untuk Beasiswa']);

    Livewire::actingAs($this->admin)
        ->test(ScholarshipStudents::class)
        ->assertActionExists('assignScholarship')
        ->callAction('assignScholarship', [
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'starts_on' => '2026-10-01',
            'ends_on' => '2027-10-01',
            'is_active' => true,
            'notes' => 'Prestasi akademik',
        ])
        ->assertHasNoActionErrors();

    expect(StudentScholarship::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('student_id', $student->id)
        ->where('scholarship_id', $scholarship->id)
        ->where('notes', 'Prestasi akademik')
        ->exists())->toBeTrue();
});

test('scholarship assignment lists tenant students with their team and age group before searching', function (): void {
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Garuda']);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Dropdown']);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
        'status' => StudentSquadMembership::STATUS_ACTIVE,
    ]);

    $formComponents = new ReflectionMethod(ScholarshipStudents::class, 'scholarshipFormComponents');
    $studentSelect = $formComponents->invoke(app(ScholarshipStudents::class))[0];

    $squad->load('ageClass');

    expect($studentSelect->isPreloaded())->toBeTrue()
        ->and($studentSelect->getOptions())->toMatchArray([
            $student->id => "Siswa Dropdown — Garuda — {$squad->ageClass->name}",
        ]);

    expect($studentSelect->getSearchResults('Siswa Dropdown'))->toMatchArray([
        $student->id => "Siswa Dropdown — Garuda — {$squad->ageClass->name}",
    ]);
});

test('assigning a full scholarship recalculates matching unpaid bills without creating a payment', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $eligibleBillType = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'billing_cycle' => 'one_time',
        'default_amount' => 100000,
    ]);
    $unrelatedBillType = BillType::factory()->create(['tenant_id' => $this->tenant->id, 'billing_cycle' => 'one_time']);
    $scholarship = Scholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'discount_type' => 'full',
        'discount_value' => null,
    ]);
    ScholarshipBillType::query()->create([
        'tenant_id' => $this->tenant->id,
        'scholarship_id' => $scholarship->id,
        'bill_type_id' => $eligibleBillType->id,
        'created_at' => now(),
    ]);
    $eligibleBill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $eligibleBillType->id,
        'original_amount' => 100000,
        'discount_amount' => 0,
        'amount_due' => 100000,
        'due_date' => now()->addWeek()->toDateString(),
        'status' => 'issued',
    ]);
    $unrelatedBill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $unrelatedBillType->id,
        'original_amount' => 50000,
        'discount_amount' => 0,
        'amount_due' => 50000,
        'due_date' => now()->addWeek()->toDateString(),
        'status' => 'issued',
    ]);
    $paidBill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $eligibleBillType->id,
        'original_amount' => 25000,
        'discount_amount' => 0,
        'amount_due' => 25000,
        'due_date' => now()->addWeek()->toDateString(),
        'status' => 'paid',
    ]);

    Livewire::actingAs($this->admin)
        ->test(ScholarshipStudents::class)
        ->callAction('assignScholarship', [
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'starts_on' => now()->toDateString(),
            'ends_on' => null,
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    expect($eligibleBill->fresh()->discount_amount)->toBe('100000.00')
        ->and($eligibleBill->fresh()->amount_due)->toBe('0.00')
        ->and($eligibleBill->fresh()->status)->toBe('scholarship_covered')
        ->and($eligibleBill->fresh()->payments()->count())->toBe(0)
        ->and($unrelatedBill->fresh()->amount_due)->toBe('50000.00')
        ->and($paidBill->fresh()->amount_due)->toBe('25000.00');
});

test('assigning a scholarship leaves bills with a pending payment attempt unchanged', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $billType = BillType::factory()->create(['tenant_id' => $this->tenant->id, 'billing_cycle' => 'one_time']);
    $scholarship = Scholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'discount_type' => 'full',
        'discount_value' => null,
    ]);
    ScholarshipBillType::query()->create([
        'tenant_id' => $this->tenant->id,
        'scholarship_id' => $scholarship->id,
        'bill_type_id' => $billType->id,
        'created_at' => now(),
    ]);
    $bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $billType->id,
        'original_amount' => 100000,
        'discount_amount' => 0,
        'amount_due' => 100000,
        'due_date' => now()->addWeek()->toDateString(),
        'status' => 'issued',
    ]);
    FinancePaymentAttempt::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $bill->id,
        'amount' => 100000,
        'status' => 'pending',
    ]);

    Livewire::actingAs($this->admin)
        ->test(ScholarshipStudents::class)
        ->callAction('assignScholarship', [
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'starts_on' => now()->toDateString(),
            'ends_on' => null,
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    expect($bill->fresh()->discount_amount)->toBe('0.00')
        ->and($bill->fresh()->amount_due)->toBe('100000.00')
        ->and($bill->fresh()->status)->toBe('issued');
});

test('scholarship covered bills have a distinct completed status label', function (): void {
    expect(StudentValueLabel::status('scholarship_covered'))->toBe('Lunas (Beasiswa)')
        ->and(StudentValueLabel::statusColor('scholarship_covered'))->toBe('success');
});

test('new bills use percentage scholarships only for linked bill types', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $eligibleBillType = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'billing_cycle' => 'one_time',
        'default_amount' => 100000,
    ]);
    $unrelatedBillType = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'billing_cycle' => 'one_time',
        'default_amount' => 80000,
    ]);
    $scholarship = Scholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'discount_type' => 'percentage',
        'discount_value' => 50,
    ]);
    ScholarshipBillType::query()->create([
        'tenant_id' => $this->tenant->id,
        'scholarship_id' => $scholarship->id,
        'bill_type_id' => $eligibleBillType->id,
        'created_at' => now(),
    ]);
    StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'scholarship_id' => $scholarship->id,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => null,
        'is_active' => true,
    ]);
    $billData = [
        'recipient_type' => CreateFinanceBill::TARGET_INDIVIDUAL,
        'student_id' => $student->id,
        'title' => 'Iuran latihan',
        'due_date' => now()->addWeek()->toDateString(),
    ];

    $eligibleBill = app(CreateFinanceBill::class)($this->admin, [...$billData, 'bill_type_id' => $eligibleBillType->id]);
    $unrelatedBill = app(CreateFinanceBill::class)($this->admin, [...$billData, 'bill_type_id' => $unrelatedBillType->id]);

    expect($eligibleBill->discount_amount)->toBe('50000.00')
        ->and($eligibleBill->amount_due)->toBe('50000.00')
        ->and($eligibleBill->status)->toBe('issued')
        ->and($unrelatedBill->discount_amount)->toBe('0.00')
        ->and($unrelatedBill->amount_due)->toBe('80000.00');
});

test('scholarship management page shows current age class and team for scholarship students', function (): void {
    $scholarship = Scholarship::factory()->create(['tenant_id' => $this->tenant->id]);
    $ageClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'KU-15']);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $ageClass->id, 'name' => 'Garuda']);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Garuda']);
    $studentScholarship = StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'scholarship_id' => $scholarship->id,
    ]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
        'status' => StudentSquadMembership::STATUS_ACTIVE,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ScholarshipStudents::class)
        ->assertCanSeeTableRecords([$studentScholarship])
        ->assertSee('KU-15')
        ->assertSee('Garuda');
});

test('admin can stop an active student scholarship from the management table', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $scholarship = Scholarship::factory()->create(['tenant_id' => $this->tenant->id]);
    $studentScholarship = StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'scholarship_id' => $scholarship->id,
        'is_active' => true,
        'ends_on' => null,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ScholarshipStudents::class)
        ->assertTableActionExists('stopScholarship', record: $studentScholarship)
        ->callAction(TestAction::make('stopScholarship')->table($studentScholarship));

    expect($studentScholarship->fresh()->is_active)->toBeFalse()
        ->and($studentScholarship->fresh()->ends_on)->not->toBeNull();
});

test('admin can edit a student scholarship from the management table', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $scholarships = collect([
        Scholarship::factory()->create(['tenant_id' => $this->tenant->id]),
        Scholarship::factory()->create(['tenant_id' => $this->tenant->id]),
    ]);
    $studentScholarship = StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'scholarship_id' => $scholarships[0]->id,
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-06-01',
        'notes' => 'Catatan awal',
    ]);

    Livewire::actingAs($this->admin)
        ->test(ScholarshipStudents::class)
        ->assertTableActionExists('editScholarship', record: $studentScholarship)
        ->callAction(TestAction::make('editScholarship')->table($studentScholarship), [
            'scholarship_id' => $scholarships[1]->id,
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-07-01',
            'is_active' => true,
            'notes' => 'Catatan diperbarui',
        ]);

    expect($studentScholarship->fresh()->scholarship_id)->toBe($scholarships[1]->id)
        ->and($studentScholarship->fresh()->notes)->toBe('Catatan diperbarui');
});

test('scholarship student export includes current age class and team', function (): void {
    $ageClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'KU-17']);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $ageClass->id, 'name' => 'Rajawali']);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Export']);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
        'status' => StudentSquadMembership::STATUS_ACTIVE,
    ]);
    $studentScholarship = StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'scholarship_id' => Scholarship::factory()->create(['tenant_id' => $this->tenant->id])->id,
    ]);

    $export = new ScholarshipStudentExport(StudentScholarship::query()->whereKey($studentScholarship->id));

    expect($export->headings())->toContain('KU', 'Tim')
        ->and($export->collection()->first()[2])->toBe('KU-17')
        ->and($export->collection()->first()[3])->toBe('Rajawali');
});

test('scholarship students page displays unique student and total fixed scholarship summaries', function (): void {
    $scholarships = collect([
        Scholarship::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Beasiswa Prestasi',
            'discount_value' => 100000,
        ]),
        Scholarship::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Beasiswa Keluarga',
            'discount_value' => 250000,
        ]),
    ]);
    $students = collect([
        User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]),
        User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]),
    ]);

    StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $students[0]->student->id,
        'scholarship_id' => $scholarships[0]->id,
    ]);
    StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $students[0]->student->id,
        'scholarship_id' => $scholarships[1]->id,
    ]);
    StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $students[1]->student->id,
        'scholarship_id' => $scholarships[1]->id,
    ]);

    $this->get('/app/scholarship-students')
        ->assertOk()
        ->assertSee('Jumlah siswa')
        ->assertSee('>2</p>', false)
        ->assertSee('Total nominal beasiswa')
        ->assertSee('Penerima aktif')
        ->assertSee('Kategori beasiswa')
        ->assertSee('Rp600.000');
});

test('scholarship students eager load only relationships used by the table', function (): void {
    $scholarship = Scholarship::factory()->create(['tenant_id' => $this->tenant->id]);
    $student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Siswa Eager Load',
    ]);
    $studentScholarship = StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'scholarship_id' => $scholarship->id,
    ]);

    $component = Livewire::actingAs($this->admin)->test(ScholarshipStudents::class);
    $record = $component
        ->instance()
        ->getTableRecords()
        ->firstWhere('id', $studentScholarship->id);

    $columns = array_keys($component->instance()->getTable()->getColumns());

    expect($record)->not->toBeNull()
        ->and($record->relationLoaded('student'))->toBeTrue()
        ->and($record->relationLoaded('scholarship'))->toBeTrue()
        ->and($record->student->getAttributes())->toHaveKeys(['id', 'student_code', 'name', 'nisn', 'nik'])
        ->and($record->scholarship->getAttributes())->toHaveKeys(['id', 'name', 'discount_type', 'discount_value'])
        ->and($component->instance()->getTable()->getColumn('student.student_code')->isToggledHiddenByDefault())->toBeTrue()
        ->and(array_search('student.student_code', $columns, true))->toBe(array_search('student.name', $columns, true) - 1)
        ->and($component->instance()->getTable()->getDefaultGroup()?->getId())->toBe('student.name')
        ->and($component->instance()->getTable()->getDefaultGroup()?->isCollapsible())->toBeTrue()
        ->and($component->instance()->getTable()->areGroupingSettingsHidden())->toBeTrue();
});

test('scholarship student export applies the selected scholarship period range', function (): void {
    $scholarship = Scholarship::factory()->create(['tenant_id' => $this->tenant->id]);
    $includedStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Dalam Range']);
    $excludedStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Siswa Di Luar Range']);

    StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $includedStudent->id,
        'scholarship_id' => $scholarship->id,
        'starts_on' => '2030-09-01',
        'ends_on' => '2030-09-12',
    ]);
    $excluded = StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $excludedStudent->id,
        'scholarship_id' => $scholarship->id,
        'starts_on' => '2030-09-21',
        'ends_on' => '2030-09-22',
    ]);

    Excel::fake();

    $this->get(route('scholarship-students.export', [
        'filters' => [
            'date_range' => [
                'date_from' => '2030-09-10',
                'date_until' => '2030-09-20',
            ],
        ],
    ]))->assertOk();

    Excel::assertDownloaded('penerima-beasiswa.xlsx', function (ScholarshipStudentExport $export) use ($includedStudent): bool {
        $rows = $export->collection();

        return $rows->count() === 1
            && $rows->first()[0] === $includedStudent->student_code
            && $rows->first()[1] === 'Siswa Dalam Range';
    });
});

test('scholarship students filter by current age class and squad in the table and export', function (): void {
    $scholarship = Scholarship::factory()->create(['tenant_id' => $this->tenant->id]);
    $ageClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'U-15']);
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $ageClass->id, 'name' => 'Garuda']);
    $includedStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Penerima Garuda']);
    $excludedStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Penerima Tim Lain']);
    $included = StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $includedStudent->id,
        'scholarship_id' => $scholarship->id,
    ]);
    $excluded = StudentScholarship::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $excludedStudent->id,
        'scholarship_id' => $scholarship->id,
    ]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $includedStudent->id,
        'squad_id' => $squad->id,
        'status' => StudentSquadMembership::STATUS_ACTIVE,
    ]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    Livewire::actingAs($this->admin)
        ->test(ScholarshipStudents::class)
        ->assertTableFilterExists('scholarship_id')
        ->assertTableFilterExists('age_class_id')
        ->assertTableFilterExists('squad_id')
        ->filterTable('age_class_id', $ageClass->id)
        ->filterTable('squad_id', $squad->id)
        ->assertCanSeeTableRecords([$included])
        ->assertCanNotSeeTableRecords([$excluded]);

    Excel::fake();

    $this->get(route('scholarship-students.export', [
        'filters' => [
            'age_class_id' => ['value' => $ageClass->id],
            'squad_id' => ['value' => $squad->id],
        ],
    ]))->assertOk();

    Excel::assertDownloaded('penerima-beasiswa.xlsx', function (ScholarshipStudentExport $export) use ($includedStudent): bool {
        $rows = $export->collection();

        return $rows->count() === 1
            && $rows->first()[0] === $includedStudent->student_code
            && $rows->first()[1] === 'Penerima Garuda';
    });
});
