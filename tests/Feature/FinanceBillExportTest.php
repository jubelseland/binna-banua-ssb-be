<?php

use App\Exports\FinanceBillExport;
use App\Filament\App\Resources\FinanceBills\FinanceBillResource;
use App\Filament\App\Resources\FinanceBills\Pages\ManageFinanceBills;
use App\Models\AgeClass;
use App\Models\BillType;
use App\Models\FinanceBill;
use App\Models\FinancePayment;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('student bills provide an excel export action and respect the selected status', function (): void {
    $student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Siswa Export Tagihan',
    ]);
    $included = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'status' => 'paid',
    ]);
    $excluded = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'status' => 'issued',
    ]);

    $tableComponent = Livewire::actingAs($this->admin)
        ->test(ManageFinanceBills::class)
        ->assertTableFilterExists('status')
        ->filterTable('status', 'paid')
        ->assertCanSeeTableRecords([$included])
        ->assertCanNotSeeTableRecords([$excluded]);

    $table = $tableComponent->instance()->getTable();
    $columnNames = array_keys($table->getColumns());

    expect($table->getFiltersTriggerAction()->isHidden())->toBeTrue()
        ->and($table->getColumn('student.student_code')->isToggledHiddenByDefault())->toBeTrue()
        ->and(array_search('student.student_code', $columnNames, true))->toBe(array_search('student.name', $columnNames, true) - 1);

    $this->get('/app/finance-bills')
        ->assertOk()
        ->assertSee('Filter periode')
        ->assertSee('Status tagihan')
        ->assertSee('Export Excel');

    Excel::fake();

    $response = $this->get(route('finance-bills.export', [
        'filters' => [
            'status' => ['value' => 'paid'],
        ],
    ]));
    $response->assertOk();

    Excel::assertDownloaded('data-tagihan-siswa.xlsx', function (FinanceBillExport $export) use ($included, $excluded, $student): bool {
        $rows = $export->collection();

        return $rows->pluck(0)->contains($included->invoice_number)
            && ! $rows->pluck(0)->contains($excluded->invoice_number)
            && $rows->first()[1] === $student->student_code
            && $rows->first()[2] === 'Siswa Export Tagihan'
            && $rows->first()[12] === 'Lunas'
            && $export->headings()[1] === 'Kode siswa';
    });
});

test('student bill filters narrow table and Excel by type, cohort, team, and dates', function (): void {
    $ageClass = AgeClass::factory()->create(['tenant_id' => $this->tenant->id]);
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $ageClass->id,
        'name' => 'Tim Export Tagihan',
    ]);
    $student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Siswa Filter Tagihan',
    ]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
        'status' => StudentSquadMembership::STATUS_ACTIVE,
    ]);
    $billType = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Iuran Khusus Filter',
        'billing_cycle' => 'one_time',
    ]);
    $otherBillType = BillType::factory()->create(['tenant_id' => $this->tenant->id, 'billing_cycle' => 'one_time']);
    $included = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $billType->id,
        'issued_at' => '2026-09-12 09:00:00',
        'due_date' => '2026-09-30',
    ]);
    $excluded = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $otherBillType->id,
        'issued_at' => '2026-09-12 09:00:00',
        'due_date' => '2026-09-30',
    ]);

    $filters = [
        'bill_type_id' => ['value' => $billType->id],
        'age_class_id' => ['value' => $ageClass->id],
        'squad_id' => ['value' => $squad->id],
        'due_date_range' => ['date_from' => '2026-09-01', 'date_until' => '2026-09-30'],
        'issued_date_range' => ['date_from' => '2026-09-01', 'date_until' => '2026-09-30'],
    ];

    Livewire::actingAs($this->admin)
        ->test(ManageFinanceBills::class)
        ->assertTableFilterExists('bill_type_id')
        ->assertTableFilterExists('age_class_id')
        ->assertTableFilterExists('squad_id')
        ->assertTableFilterExists('due_date_range')
        ->assertTableFilterExists('issued_date_range')
        ->set('tableFilters', $filters)
        ->assertCanSeeTableRecords([$included])
        ->assertCanNotSeeTableRecords([$excluded]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageFinanceBills::class)
        ->set('tableFilters', $filters);
    $getExportFilters = new ReflectionMethod(ManageFinanceBills::class, 'getExportFilters');
    $getExportFilters->setAccessible(true);

    expect($getExportFilters->invoke($component->instance()))->toBe($filters);

    Excel::fake();

    $this->get(route('finance-bills.export', ['filters' => $filters]))->assertOk();

    Excel::assertDownloaded('data-tagihan-siswa.xlsx', function (FinanceBillExport $export) use ($included, $excluded): bool {
        $invoiceNumbers = $export->collection()->pluck(0);

        return $invoiceNumbers->contains($included->invoice_number)
            && ! $invoiceNumbers->contains($excluded->invoice_number);
    });
});

test('student bill overdue filter includes unpaid bills whose due date has passed', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $overdueByDate = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'status' => 'issued',
        'due_date' => today()->subDay()->toDateString(),
    ]);
    $notOverdue = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'status' => 'issued',
        'due_date' => today()->addDay()->toDateString(),
    ]);
    $paidButPastDue = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'status' => 'paid',
        'due_date' => today()->subDay()->toDateString(),
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManageFinanceBills::class)
        ->filterTable('status', 'overdue')
        ->assertSee('Jatuh tempo')
        ->assertCanSeeTableRecords([$overdueByDate])
        ->assertCanNotSeeTableRecords([$notOverdue, $paidButPastDue]);

    expect(FinanceBillResource::effectiveStatus($overdueByDate->fresh()))->toBe('overdue')
        ->and(FinanceBillResource::effectiveStatus($notOverdue->fresh()))->toBe('issued')
        ->and(FinanceBillResource::effectiveStatus($paidButPastDue->fresh()))->toBe('paid');

    Excel::fake();

    $this->get(route('finance-bills.export', ['filters' => ['status' => ['value' => 'overdue']]]))->assertOk();

    Excel::assertDownloaded('data-tagihan-siswa.xlsx', function (FinanceBillExport $export) use ($overdueByDate, $notOverdue, $paidButPastDue): bool {
        $invoiceNumbers = $export->collection()->pluck(0);

        return $invoiceNumbers->contains($overdueByDate->invoice_number)
            && ! $invoiceNumbers->contains($notOverdue->invoice_number)
            && ! $invoiceNumbers->contains($paidButPastDue->invoice_number);
    });
});

test('student bills eager load table relationships and payment totals', function (): void {
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $billType = BillType::factory()->create(['tenant_id' => $this->tenant->id]);
    $bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $billType->id,
    ]);
    FinancePayment::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $bill->id,
        'amount_paid' => 125000,
    ]);

    $record = FinanceBillResource::getEloquentQuery()
        ->whereKey($bill->getKey())
        ->firstOrFail();

    expect($record->relationLoaded('student'))->toBeTrue()
        ->and($record->student->student_code)->toBe($student->student_code)
        ->and($record->relationLoaded('billType'))->toBeTrue()
        ->and($record->payments_sum_amount_paid)->toEqual('125000.00');
});

test('finance bill export route is protected and available by name', function (): void {
    expect(Route::has('finance-bills.export'))->toBeTrue();

    auth()->logout();

    $this->get(route('finance-bills.export'))->assertRedirectToRoute('login');
});

test('daftar tagihan mengelompokkan seluruh tagihan siswa secara menyatu per nama siswa', function (): void {
    $alya = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Alya Draft',
    ]);
    $bagas = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Bagas Subagja',
    ]);
    $billTypeSpp = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'SPP',
    ]);
    $billTypeBaju = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Bayar Baju',
        'billing_cycle' => 'one_time',
    ]);

    FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $alya->id,
        'bill_type_id' => $billTypeSpp->id,
        'invoice_number' => 'INV/2026/12/001',
        'created_at' => now()->subMinutes(4),
    ]);
    FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $bagas->id,
        'bill_type_id' => $billTypeSpp->id,
        'invoice_number' => 'INV/2026/12/002',
        'created_at' => now()->subMinutes(3),
    ]);
    FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $alya->id,
        'bill_type_id' => $billTypeBaju->id,
        'invoice_number' => 'INV/2026/12/003',
        'created_at' => now()->subMinutes(2),
    ]);
    FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $bagas->id,
        'bill_type_id' => $billTypeBaju->id,
        'invoice_number' => 'INV/2026/12/004',
        'created_at' => now()->subMinute(),
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageFinanceBills::class);

    $orderedInvoiceNumbers = $component->instance()
        ->getTableRecords()
        ->pluck('invoice_number')
        ->values()
        ->all();

    expect($orderedInvoiceNumbers)->toBe([
        'INV/2026/12/003',
        'INV/2026/12/001',
        'INV/2026/12/004',
        'INV/2026/12/002',
    ]);
});

test('top filter controls filter summary cards, table records, and excel export together', function (): void {
    $student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Siswa Sinkron Filter',
    ]);
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Tim Sinkron',
    ]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
        'status' => StudentSquadMembership::STATUS_ACTIVE,
    ]);
    $sppType = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'SPP Sinkron',
        'billing_cycle' => 'one_time',
    ]);
    $bajuType = BillType::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Baju Sinkron',
        'billing_cycle' => 'one_time',
    ]);

    $todaySpp = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $sppType->id,
        'amount_due' => 300000,
        'original_amount' => 300000,
        'issued_at' => today(),
        'status' => 'paid',
    ]);
    FinancePayment::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $todaySpp->id,
        'amount_paid' => 300000,
        'settled_at' => today(),
    ]);
    $todayBaju = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $bajuType->id,
        'amount_due' => 50000,
        'original_amount' => 50000,
        'issued_at' => today(),
        'status' => 'issued',
    ]);
    $previousMonthBill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'bill_type_id' => $sppType->id,
        'amount_due' => 200000,
        'original_amount' => 200000,
        'issued_at' => today()->subMonthsNoOverflow(2),
        'status' => 'issued',
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(ManageFinanceBills::class)
        ->assertSet('tableFilters.summary_period.value', 'this_month')
        ->assertCanSeeTableRecords([$todaySpp, $todayBaju])
        ->assertCanNotSeeTableRecords([$previousMonthBill])
        ->set('tableFilters.summary_period.value', 'today')
        ->set('tableFilters.bill_type_id.value', $sppType->id)
        ->assertCanSeeTableRecords([$todaySpp])
        ->assertCanNotSeeTableRecords([$todayBaju, $previousMonthBill])
        ->assertSee('Rp300.000')
        ->assertSee('Periode aktif:')
        ->assertSee('Hari ini');

    $getExportFilters = new ReflectionMethod(ManageFinanceBills::class, 'getExportFilters');
    $getExportFilters->setAccessible(true);
    $exportFilters = $getExportFilters->invoke($component->instance());

    expect($exportFilters)->toBe([
        'summary_period' => ['value' => 'today'],
        'bill_type_id' => ['value' => $sppType->id],
    ]);

    Excel::fake();

    $this->get(route('finance-bills.export', ['filters' => $exportFilters]))->assertOk();

    Excel::assertDownloaded('data-tagihan-siswa.xlsx', function (FinanceBillExport $export) use ($todaySpp, $todayBaju, $previousMonthBill): bool {
        $invoiceNumbers = $export->collection()->pluck(0);

        return $invoiceNumbers->contains($todaySpp->invoice_number)
            && ! $invoiceNumbers->contains($todayBaju->invoice_number)
            && ! $invoiceNumbers->contains($previousMonthBill->invoice_number);
    });
});
