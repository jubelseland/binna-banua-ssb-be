<?php

use App\Actions\Finance\SettleFinancePayment;
use App\Filament\App\Resources\FinanceBills\FinanceBillResource;
use App\Filament\App\Resources\FinanceBills\Pages\ManageFinanceBills;
use App\Filament\App\Resources\FinanceBills\Pages\ViewFinanceBill;
use App\Filament\App\Widgets\FinanceBillSummaryStats;
use App\Models\FinanceBill;
use App\Models\FinancePaymentAttempt;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
});

function financeApiToken(User $user): string
{
    return $user->createToken('finance-api-test')->plainTextToken;
}

function financePaymentMethodId(string $tenantId, string $code = 'transfer'): string
{
    return (string) PaymentMethod::query()->where('tenant_id', $tenantId)->where('code', $code)->value('id');
}

test('student finance API exposes summary, bills, details, history and receipt download', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'title' => 'SPP September 2026',
        'amount_due' => 500000,
        'original_amount' => 500000,
        'status' => 'issued',
    ]);
    expect($bill->refresh()->invoice_number)->toBe(FinanceBill::invoiceNumberFromId((string) $bill->id));
    $token = financeApiToken($student);

    $this->withToken($token)
        ->getJson('/api/v1/pwa/student/bills/summary')
        ->assertOk()
        ->assertJsonPath('data.total_bills', 1)
        ->assertJsonPath('data.total_amount', 500000)
        ->assertJsonPath('data.total_paid', 0)
        ->assertJsonPath('data.total_outstanding', 500000)
        ->assertJsonPath('data.status_counts.issued', 1)
        ->assertJsonPath('data.status_labels.issued', 'Terbit');

    $this->app['auth']->forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/pwa/student/bills')
        ->assertOk()
        ->assertJsonPath('data.0.id', $bill->id)
        ->assertJsonPath('data.0.invoice_number', $bill->invoice_number)
        ->assertJsonPath('data.0.status', 'Terbit')
        ->assertJsonPath('data.0.status_code', 'issued')
        ->assertJsonPath('data.0.total_paid', 0)
        ->assertJsonPath('data.0.outstanding_amount', 500000)
        ->assertJsonPath('data.0.receipt_available', false);

    $this->app['auth']->forgetGuards();
    $attempt = $this->withToken($token)
        ->postJson('/api/v1/pwa/student/bills/' . $bill->id . '/payment-attempts', [
            'amount' => 500000,
            'payment_method_id' => financePaymentMethodId($this->tenant->id),
        ])
        ->assertCreated()
        ->assertJsonPath('data.invoice_number', $bill->invoice_number)
        ->assertJsonPath('data.status_code', 'pending')
        ->json('data');

    app(SettleFinancePayment::class)($admin, $attempt['id']);
    $bill->refresh();

    $this->app['auth']->forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/pwa/student/bills/' . $bill->id)
        ->assertOk()
        ->assertJsonPath('data.status_code', 'paid')
        ->assertJsonPath('data.total_paid', 500000)
        ->assertJsonPath('data.outstanding_amount', 0)
        ->assertJsonPath('data.invoice_number', $bill->invoice_number)
        ->assertJsonPath('data.payments.0.amount_paid', 500000)
        ->assertJsonPath('data.payment_attempts.0.status_code', 'paid');

    $this->app['auth']->forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/pwa/student/bills/' . $bill->id . '/payments')
        ->assertOk()
        ->assertJsonPath('data.0.finance_bill_id', $bill->id)
        ->assertJsonPath('data.0.invoice_number', $bill->invoice_number)
        ->assertJsonPath('data.0.payment_method.code', 'transfer');

    $this->app['auth']->forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/pwa/student/payment-history')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.invoice_number', $bill->invoice_number)
        ->assertJsonPath('data.0.bill.status', 'Lunas');

    $this->app['auth']->forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/pwa/student/bills/' . $bill->id . '/receipt')
        ->assertOk()
        ->assertJsonPath('data.invoice_number', $bill->invoice_number)
        ->assertJsonPath('data.receipt_number', $bill->invoice_number)
        ->assertJsonPath('data.bill.invoice_number', $bill->invoice_number)
        ->assertJsonPath('data.bill.status', 'Lunas')
        ->assertJsonPath('data.download_format', 'pdf');

    $this->app['auth']->forgetGuards();
    $downloadResponse = $this->withToken($token)
        ->get('/api/v1/pwa/student/bills/' . $bill->id . '/receipt.pdf');

    $downloadResponse
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="kwitansi-' . $bill->invoice_number . '.pdf"');

    expect($downloadResponse->getContent())->toStartWith('%PDF');
});

test('finance bills dashboard and API use Indonesian bill status labels', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'status' => 'cancelled',
    ]);
    $token = financeApiToken($student);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    $component = Livewire::actingAs($admin)->test(ManageFinanceBills::class);
    $statusColumn = collect($component->instance()->getTable()->getColumns())
        ->first(fn (object $column): bool => $column->getName() === 'status');

    expect($statusColumn)->not->toBeNull()
        ->and($statusColumn->formatState($bill->status))->toBe('Dibatalkan')
        ->and($component->instance()->getTable()->getDefaultGroup()?->getId())->toBe('student.name')
        ->and($component->instance()->getTable()->getDefaultGroup()?->isCollapsible())->toBeTrue()
        ->and($component->instance()->getTable()->areGroupingSettingsHidden())->toBeTrue();

    Livewire::actingAs($admin)
        ->test(ViewFinanceBill::class, ['record' => $bill->id])
        ->assertFormSet(['invoice_number' => $bill->invoice_number]);

    $this->withToken($token)
        ->getJson('/api/v1/pwa/student/bills')
        ->assertOk()
        ->assertJsonPath('data.0.status', 'Dibatalkan')
        ->assertJsonPath('data.0.invoice_number', $bill->invoice_number)
        ->assertJsonPath('data.0.status_code', 'cancelled');
});

test('finance bills dashboard highlights bills without payment attempts', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $unsubmittedBill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'amount_due' => 400000,
        'original_amount' => 400000,
        'due_date' => today()->subDay()->toDateString(),
        'status' => 'issued',
    ]);
    $submittedBill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'amount_due' => 250000,
        'original_amount' => 250000,
        'status' => 'issued',
    ]);
    FinancePaymentAttempt::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $submittedBill->id,
        'status' => 'pending',
    ]);
    $paidBill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'amount_due' => 300000,
        'original_amount' => 300000,
        'status' => 'paid',
    ]);
    FinancePaymentAttempt::factory()->create([
        'tenant_id' => $this->tenant->id,
        'finance_bill_id' => $paidBill->id,
        'status' => 'paid',
    ]);

    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
    $widget = new FinanceBillSummaryStats;
    $stats = (new ReflectionMethod(FinanceBillSummaryStats::class, 'getStats'))->invoke($widget);
    $cards = collect($stats)->keyBy(fn (object $stat): string => $stat->getLabel());

    expect($cards['Total tagihan']->getValue())->toBe('3')
        ->and($cards['Yang Sudah Bayar Tagihan']->getValue())->toBe('1')
        ->and($cards['Belum bayar Tagihan']->getValue())->toBe('1')
        ->and($cards['Jatuh tempo belum dibayar']->getValue())->toBe('1')
        ->and($cards['Jatuh tempo belum dibayar']->getDescription())->toBe('Rp400.000 perlu ditindaklanjuti');

    Livewire::actingAs($admin)
        ->test(ManageFinanceBills::class)
        ->assertSee('Belum bayar Tagihan')
        ->assertSee('Yang Sudah Bayar Tagihan')
        ->assertDontSee('Nominal belum diverifikasi');
});

test('finance bills dashboard exposes only the web receipt action for paid bills', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'status' => 'paid',
    ]);

    Filament::setCurrentPanel(Filament::getPanel('ssb'));

    Livewire::actingAs($admin)
        ->test(ManageFinanceBills::class)
        ->assertCanSeeTableRecords([$bill])
        ->assertTableActionVisible('receipt', $bill)
        ->assertTableActionShouldOpenUrlInNewTab('receipt', $bill)
        ->assertTableActionHasUrl('receipt', route('finance-bills.receipt.pdf', ['bill' => $bill]), $bill);
});

test('student finance API rejects overpayment and hides receipts before settlement', function (): void {
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'amount_due' => 100000,
        'original_amount' => 100000,
        'status' => 'issued',
    ]);
    $token = financeApiToken($student);

    $this->withToken($token)
        ->postJson('/api/v1/pwa/student/bills/' . $bill->id . '/payment-attempts', [
            'amount' => 100001,
            'payment_method_id' => financePaymentMethodId($this->tenant->id),
        ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'AMOUNT_EXCEEDS_OUTSTANDING');

    $this->app['auth']->forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/pwa/student/bills/' . $bill->id . '/receipt')
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'RECEIPT_NOT_AVAILABLE');
});

test('student finance API rejects a second payment for a paid bill', function (): void {
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $bill = FinanceBill::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->student->id,
        'status' => 'paid',
    ]);

    $this->withToken(financeApiToken($student))
        ->postJson('/api/v1/pwa/student/bills/' . $bill->id . '/payment-attempts', [
            'amount' => 100000,
            'payment_method_id' => financePaymentMethodId($this->tenant->id),
        ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'BILL_ALREADY_PAID')
        ->assertJsonPath('message', 'Tagihan ini sudah lunas. Tidak perlu mengirim pembayaran lagi.');
});

test('web finance bill query exposes the same paid total used by the API', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $bill = FinanceBill::factory()->create(['tenant_id' => $this->tenant->id]);
    $attempt = FinancePaymentAttempt::factory()->create(['tenant_id' => $this->tenant->id, 'finance_bill_id' => $bill->id, 'amount' => 250000, 'status' => 'paid']);
    $bill->payments()->create(['tenant_id' => $this->tenant->id, 'payment_attempt_id' => $attempt->id, 'amount_paid' => 250000, 'fee_amount' => 0, 'paid_at' => now(), 'settled_at' => now()]);

    $this->actingAs($admin);
    $record = FinanceBillResource::getEloquentQuery()->whereKey($bill->id)->firstOrFail();

    expect((float) $record->payments_sum_amount_paid)->toBe(250000.0);
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
