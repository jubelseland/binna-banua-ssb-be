<?php

use App\Exports\FinanceBillExport;
use App\Filament\App\Resources\FinanceBills\Pages\ManageFinanceBills;
use App\Models\FinanceBill;
use App\Models\Role;
use App\Models\Student;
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

    Livewire::actingAs($this->admin)
        ->test(ManageFinanceBills::class)
        ->assertTableFilterExists('status')
        ->filterTable('status', 'paid')
        ->assertCanSeeTableRecords([$included])
        ->assertCanNotSeeTableRecords([$excluded]);

    $this->get('/app/finance-bills')
        ->assertOk()
        ->assertSee('Export Excel');

    Excel::fake();

    $response = $this->get(route('finance-bills.export', [
        'filters' => [
            'status' => ['value' => 'paid'],
        ],
    ]));
    $response->assertOk();

    Excel::assertDownloaded('data-tagihan-siswa.xlsx', function (FinanceBillExport $export) use ($included, $excluded): bool {
        $rows = $export->collection();

        return $rows->pluck(0)->contains($included->invoice_number)
            && ! $rows->pluck(0)->contains($excluded->invoice_number)
            && $rows->first()[1] === 'Siswa Export Tagihan'
            && $rows->first()[11] === 'Lunas';
    });
});

test('finance bill export route is protected and available by name', function (): void {
    expect(Route::has('finance-bills.export'))->toBeTrue();

    auth()->logout();

    $this->get(route('finance-bills.export'))->assertRedirectToRoute('login');
});
